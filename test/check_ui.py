import os,subprocess,time,json,urllib.request,urllib.error
from pathlib import Path
from playwright.sync_api import sync_playwright
root=Path(__file__).resolve().parents[1]; os.chdir(root)
fixture=root/'tests/fixture.json'; original=fixture.read_text(); results=[]
def record(name,passed,details):
    results.append({'test':name,'passed':bool(passed),'details':details})
def server(mode,port):
    return subprocess.Popen(['php','-d','display_errors=0','-S',f'127.0.0.1:{port}','-t','public','tests/router.php'],env={**os.environ,'UI_FIXTURE_MODE':mode},stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
servers=[server('normal',8764),server('empty',8765),server('failure',8766)]
try:
    time.sleep(.5)
    with sync_playwright() as pw:
        browser=pw.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
        page=browser.new_page(); base='http://127.0.0.1:8764'
        def load(url):
            from types import SimpleNamespace
            try:
                res=urllib.request.urlopen(url); status=res.status; data=res.read()
            except urllib.error.HTTPError as ex:
                status=ex.code; data=ex.read()
            html=data.decode().replace('<link rel="stylesheet" href="style.css">','<style>'+Path('public/style.css').read_text()+'</style>')
            page.set_content(html)
            return SimpleNamespace(status=status)
        for w,h in [(1280,800),(768,900),(360,800)]:
            page.set_viewport_size({'width':w,'height':h})
            res=load(base+'/requests.php');page.screenshot(path=f'screenshots/list-{w}.png')
            size=page.evaluate('({scroll:document.documentElement.scrollWidth,width:innerWidth})')
            record(f'Список {w}px',res.status==200 and size['scroll']<=w and page.locator('.ticket').count()==5,f"HTTP {res.status}; ширина документа {size['scroll']} px; 5 карточек")
            load(base+'/'+page.locator('.ticket').first.get_attribute('href')); page.screenshot(path=f'screenshots/detail-{w}.png')
            size=page.evaluate('document.documentElement.scrollWidth');record(f'Карточка {w}px',size<=w and page.locator('h1').inner_text().startswith('Заявка № 60'),f'Ширина документа {size} px; открыта заявка № 60')
        page.set_viewport_size({'width':1280,'height':800});load(base+'/requests.php');page.keyboard.press('Tab');page.keyboard.press('Tab');focus=page.evaluate('({text:document.activeElement.innerText,outline:getComputedStyle(document.activeElement).outlineStyle})');record('Клавиатура и подпись',focus['outline']=='solid' and page.locator('label[for=q]').count()==1,f"Фокус: {focus['text']}; outline: {focus['outline']}; label связан с q")
        r=load(base+'/request.php?id=999999');record('Нет записи',r.status==404 and page.locator('h1').inner_text()=='Не найдено',f'HTTP {r.status}');page.screenshot(path='screenshots/not-found.png')
        r=load('http://127.0.0.1:8765/requests.php');record('Пустой список',r.status==200 and page.get_by_text('Заявок пока нет').count()==1,'Сообщение «Заявок пока нет»');page.screenshot(path='screenshots/empty.png')
        r=load('http://127.0.0.1:8766/requests.php');record('Недоступность БД',r.status==503 and page.locator('h1').inner_text()=='Данные недоступны' and 'PDO' not in page.locator('body').inner_text(),f'HTTP {r.status}; без технических подробностей');page.screenshot(path='screenshots/unavailable.png')
        data=json.loads(original);data[0]['description']='Учебная проверка обновления записи';fixture.write_text(json.dumps(data,ensure_ascii=False));load(base+'/request.php?id=60');record('Изменение источника тестовых данных',page.get_by_text('Учебная проверка обновления записи').count()==1,'Изменённый JSON отображается после запроса; MySQL не проверялся');browser.close()
finally:
    fixture.write_text(original)
    for p in servers:p.terminate();p.wait()
    Path('tests/ui-results.json').write_text(json.dumps(results,ensure_ascii=False,indent=2));print(json.dumps(results,ensure_ascii=False,indent=2))
