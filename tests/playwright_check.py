import os, sys, json, re
from pathlib import Path
from datetime import datetime
from playwright.sync_api import sync_playwright, expect

BASE = os.getenv('TAKT_URL', 'https://takt-plan.infinityfreeapp.com/').rstrip('/') + '/'
OUT = Path(__file__).resolve().parent / 'playwright_results'
OUT.mkdir(exist_ok=True)
results = []

def run(name, fn):
    try:
        fn()
        status, detail = 'PASS', ''
    except Exception as exc:
        detail = str(exc)[:1800]
        status = 'BLOCKED' if any(t in detail for t in ('ERR_BLOCKED_BY_ADMINISTRATOR','ERR_NAME_NOT_RESOLVED','ERR_CONNECTION_REFUSED')) else 'FAIL'
    results.append({'test':name, 'status':status, 'detail':detail})
    print(f'{status}: {name}', flush=True)

def open_ok(page, path):
    response = page.goto(BASE + path, wait_until='domcontentloaded', timeout=20000)
    assert response and response.status == 200, f'{path}: HTTP {response.status if response else "?"}'
    expect(page.locator('body')).to_be_visible()
    expect(page.locator('title')).to_have_text(re.compile('ТАКТ'))

with sync_playwright() as p:
    options = {'headless':True}
    if os.getenv('CHROMIUM_PATH'): options['executable_path'] = os.environ['CHROMIUM_PATH']
    browser = p.chromium.launch(**options)
    ctx = browser.new_context(viewport={'width':1280,'height':800}, locale='ru-RU')
    page = ctx.new_page()
    page.set_default_timeout(6000)
    def landing():
        open_ok(page,'index.php')
        expect(page.locator('h1')).to_contain_text('Тренировки')
        page.screenshot(path=OUT/'01_home.png',full_page=True)
    run('01. Главная страница', landing)
    def login():
        open_ok(page,'login.php')
        expect(page.locator('#login-form input[name=email]')).to_be_visible()
        expect(page.locator('#login-form input[name=password]')).to_be_visible()
    run('02. Форма входа',login)
    def registration():
        open_ok(page,'register.php')
        consent = page.locator('input[name=privacy_consent]')
        expect(consent).to_be_visible(); expect(consent).not_to_be_checked()
        assert consent.evaluate('(el) => el.required')
        expect(page.locator('a[href="consent.php"]')).to_be_visible()
        page.locator('select[name=gender]').select_option('male')
        expect(page.locator('[data-cycle]')).to_be_hidden()
        page.locator('select[name=gender]').select_option('female')
        expect(page.locator('[data-cycle]')).to_be_visible()
        page.screenshot(path=OUT/'03_registration.png',full_page=True)
    run('03. Регистрация: согласие и поля цикла',registration)
    def policy():
        open_ok(page,'privacy.php'); expect(page.locator('h1')).to_contain_text('Политика')
        open_ok(page,'consent.php'); expect(page.locator('h1')).to_contain_text('Согласие')
    run('04. Политика и согласие',policy)
    def cookies():
        open_ok(page,'index.php'); ctx.clear_cookies(); page.reload(wait_until='domcontentloaded')
        expect(page.locator('[data-cookie-panel]')).to_be_visible()
        page.locator('[data-cookie-choice=essential]').click()
        expect(page.locator('[data-cookie-panel]')).to_be_hidden()
        page.reload(wait_until='domcontentloaded')
        expect(page.locator('[data-cookie-panel]')).to_be_hidden()
        assert any(x['name']=='takt_cookie_choice' and x['value']=='essential' for x in ctx.cookies())
        page.locator('[data-cookie-open]').click(); expect(page.locator('[data-cookie-panel]')).to_be_visible()
        page.locator('[data-cookie-choice=all]').click()
        assert any(x['name']=='takt_cookie_choice' and x['value']=='all' for x in ctx.cookies())
    run('05. Сохранение и изменение выбора cookie',cookies)
    def mobile():
        for width in (320,375,768,1280):
            page.set_viewport_size({'width':width,'height':800})
            for route in ('index.php','login.php','register.php'):
                open_ok(page,route)
                page.evaluate('document.fonts.ready')
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), f'{route}: overflow at {width}px'
            if width==375: page.screenshot(path=OUT/'06_mobile.png',full_page=True)
        page.set_viewport_size({'width':1280,'height':800})
    run('06. Адаптивность публичных страниц 320/375/768/1280 px',mobile)
    def guest_access():
        for route in ('dashboard.php','calendar.php','admin.php','trainer.php'):
            open_ok(page,route)
            expect(page).to_have_url(re.compile(r'/login\.php$'))
        r=page.request.get(BASE+'api/reminders.php'); assert r.status==401, f'HTTP {r.status}'
    run('07. Запрет доступа гостю',guest_access)
    # Optional: log in to a dedicated test client only, without saving profile or purchasing anything.
    email, password = os.getenv('TAKT_TEST_EMAIL'), os.getenv('TAKT_TEST_PASSWORD')
    if '--client' in sys.argv and not (email and password):
        from getpass import getpass
        email = input('Test client email (Enter to skip): ').strip()
        password = getpass('Test client password: ') if email else ''
    if email and password:
        def client():
            open_ok(page,'login.php'); page.locator('#login-form input[name=email]').fill(email)
            page.locator('#login-form input[name=password]').fill(password)
            page.locator('#login-form button[type=submit]').click()
            expect(page).to_have_url(re.compile(r'/dashboard\.php$'),timeout=15000)
            for route in ('calendar.php','exercises.php','marketplace.php','profile.php'):
                open_ok(page,route)
            page.screenshot(path=OUT/'08_profile.png',full_page=True)
            resp=page.goto(BASE+'admin.php'); assert resp and resp.status==403
        run('08. Клиент: вход, страницы, запрет админки',client)
        def metrics():
            open_ok(page,'profile.php')
            today=page.locator('meta[name=app-today]').get_attribute('content')
            day=datetime.fromisoformat(today)
            page.locator('[name=gender]').select_option('female')
            page.locator('[name=birth_date]').fill(f'{day.year-27}-01-01')
            page.locator('[name=height]').fill('168'); page.locator('[name=weight]').fill('63.5')
            page.locator('[name=goal]').select_option('wellness')
            expect(page.locator('[data-bmr]')).to_have_text(re.compile(r'1\s*389'))
            expect(page.locator('[data-calories]')).to_have_text(re.compile(r'1\s*910'))
            page.screenshot(path=OUT/'09_metrics.png',full_page=True)
        run('09. Расчёт BMR на странице профиля без сохранения',metrics)
        def reminders():
            open_ok(page,'calendar.php'); page.locator('#reminder-trigger').click()
            expect(page.locator('#reminder-dialog')).to_be_visible()
            r=page.request.get(BASE+'api/reminders.php'); assert r.status==200
            assert isinstance(r.json()['reminders'],list)
        run('10. Напоминания клиента',reminders)
    else:
        for name in ('08. Клиент: вход, страницы, запрет админки','09. Расчёт BMR на странице профиля без сохранения','10. Напоминания клиента'):
            results.append({'test':name,'status':'SKIP','detail':'Не указаны TAKT_TEST_EMAIL и TAKT_TEST_PASSWORD'})
    browser.close()
report={'base':BASE,'timestamp':datetime.now().astimezone().isoformat(),'results':results}
(OUT/'results.json').write_text(json.dumps(report,ensure_ascii=False,indent=2),encoding='utf-8')
from html import escape
rows=''.join(f'<tr><td>{escape(x["test"])}</td><td>{escape(x["status"])}</td><td>{escape(x["detail"])}</td></tr>' for x in results)
(OUT/'report.html').write_text('<!doctype html><meta charset="utf-8"><title>ТАКТ — результаты Playwright</title><style>body{font:16px Arial;margin:32px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #aaa;padding:10px;vertical-align:top}td:last-child{white-space:pre-wrap;overflow-wrap:anywhere}</style><h1>Результаты Playwright</h1><p>'+escape(BASE)+' | '+escape(report['timestamp'])+'</p><table><tr><th>Сценарий</th><th>Статус</th><th>Подробности</th></tr>'+rows+'</table>',encoding='utf-8')
sys.exit(int(any(x['status'] in ('FAIL','BLOCKED') for x in results)))
