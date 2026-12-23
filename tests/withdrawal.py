"""Run with Python Playwright, Chromium and PHP. No external scripts or live stores."""
import html
import json
import os
from pathlib import Path
import subprocess
from urllib.parse import urlsplit

from playwright.sync_api import sync_playwright

root = Path(__file__).resolve().parents[1]
assets = root / 'zc_plugins/PrivacyPRO/v1.0.7/catalog/assets'
config = json.loads(subprocess.check_output(
    [os.environ.get('PHP_BIN', 'php'), str(root / 'tests/storefront.php'), 'browser_fixture']
))
config['categories']['analytics'].update(scripts=['/pulse.js'], cookies=['test_cookie|/'])
config['categories']['preferences'].update(scripts=['/prefs.js'])
config['categories']['advertising'].update(scripts=['/ads.js'])
data = html.escape(json.dumps(config))
document = f"""<!doctype html><html><head>
<script defer src="/privacy-pro.js" data-config="{data}"></script>
</head><body><script type="text/plain" data-privacy-pro="analytics">window.inlineRan=true</script>
</body></html>"""
scripts = {
    '/privacy-pro.js': (assets / 'privacy-pro.js').read_text(),
    '/pulse.js': "document.cookie='test_cookie=on; path=/'; window.ticks=0; setInterval(()=>window.ticks++,20)",
    '/prefs.js': 'window.starts=(window.starts || 0)+1',
    '/ads.js': 'window.ads=true',
}
url = 'https://test.invalid/shop/index.php?main_page=shopping_cart&ref=a%23b%26c'


def serve(route):
    path = urlsplit(route.request.url).path
    if path in scripts:
        route.fulfill(content_type='application/javascript', body=scripts[path])
    elif path == '/shop/index.php':
        route.fulfill(content_type='text/html', body=document)
    else:
        route.abort()


def exercise(browser, fragment):
    context = browser.new_context()
    context.route('**/*', serve)
    page = context.new_page()
    page.set_default_timeout(15000)
    page.goto(url + fragment)
    assert page.evaluate('!window.ticks && !window.inlineRan && !window.starts && !window.ads')
    page.get_by_role('switch', name='Analytics').check()
    page.locator('.pp-save').click()
    page.wait_for_function('window.ticks > 2 && window.inlineRan')
    assert page.evaluate('document.cookie.includes("test_cookie=on")')
    page.evaluate('window.oldDocument = true')
    page.locator('.pp-launcher').click()
    page.get_by_role('switch', name='Analytics').uncheck()
    page.get_by_role('switch', name='Preferences').check()
    page.locator('.pp-save').click()
    page.wait_for_function('!window.oldDocument && window.starts === 1')
    assert page.url == url
    assert page.evaluate('!window.ticks && !window.inlineRan && !window.ads && !document.cookie.includes("test_cookie=")')
    page.reload()
    page.wait_for_function('window.starts === 1 && !PrivacyPRO.consent.analytics')
    assert page.evaluate('!window.ticks && !window.inlineRan')
    context.close()


def sync_tabs(browser):
    context = browser.new_context()
    context.route('**/*', serve)
    first, second = context.new_page(), context.new_page()
    for page in (first, second):
        page.set_default_timeout(15000)
        page.goto(url + '#seView')
    first.get_by_role('button', name='Accept all').click()
    for page in (first, second):
        page.wait_for_function('window.ticks > 1 && window.ads && window.inlineRan')
        page.evaluate('window.oldDocument = true')
    first.locator('.pp-launcher').click()
    first.get_by_role('button', name='Reject optional').click()
    for page in (first, second):
        page.wait_for_function('!window.oldDocument && window.PrivacyPRO && !PrivacyPRO.consent.analytics')
        assert page.url == url and page.evaluate('!window.ticks && !window.inlineRan && !window.ads && !window.starts')
    context.close()


def global_privacy_control(browser):
    context = browser.new_context()
    context.route('**/*', serve)
    context.add_init_script("Object.defineProperty(navigator, 'globalPrivacyControl', {value:true})")
    page = context.new_page()
    page.goto(url + '#cartInstructionsDisplay')
    page.get_by_role('button', name='Accept all').click()
    page.wait_for_function('window.ticks > 1 && window.starts === 1')
    assert page.evaluate('!window.ads && !PrivacyPRO.consent.advertising')
    context.close()


with sync_playwright() as engine:
    browser = engine.chromium.launch(executable_path=os.environ.get('CHROMIUM_BIN'))
    for fragment in ('', '#', '#cartInstructionsDisplay', '#seView', '#nested#second'):
        exercise(browser, fragment)
        print('Passed', fragment or 'no fragment')
    sync_tabs(browser)
    print('Passed cross-tab withdrawal')
    global_privacy_control(browser)
    print('Passed Global Privacy Control')
    browser.close()
