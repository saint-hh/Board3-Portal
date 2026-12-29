"""Neu laden, offene Spalten und automatischer Bilderwechsel"""
from pw import *
reset()
for k,v in dict(board3_mobile_nav=1,board3_show_all_pages=2,board3_show_all_side=2,board3_mobile_post=1).items(): cfg(k,v)
pg=dev(390,844,IPH); login(pg)
def mid(n): return sql(f"select module_id from phpbb_portal_modules where module_classname like '%{n}' and module_status=1 order by module_id limit 1")
a=ACP(p0:=ctx()) if False else None
# Module anlegen, falls sie fehlen
ad=ctx(); login(ad); a=ACP(ad)
for n,col in(('random_images','left'),('random_topic','left'),('random_member','left'),('language_select','left'),('stylechanger','left')):
    if not mid(n): print(' hinzu',n,'success' in a.add(col,'\\board3\\portal\\modules\\'+n).lower())
sql("update phpbb_styles set style_active=1"); sql("update phpbb_config set config_value=0 where config_name='override_user_style'"); cc()
sql("update phpbb_portal_modules set module_status=1, module_mobile=0, module_column=1, module_order=module_order+20 where module_classname regexp 'random|language'"); cc()
print(sql("select module_id,module_column,module_classname from phpbb_portal_modules where module_classname regexp 'random|style|language'"))
OPEN="()=>{let t=document.querySelector('.portal-tab-left');t.click()}"
def isopen(): return pg.locator('dialog.portal-panel[open]').count()
for page in('/app.php/portal','/index.php'):
    pg.goto(B+page); pg.evaluate(OPEN); time.sleep(.6)
    for n in('random_images','random_topic','random_member'):
        i=mid(n); 
        if not pg.locator(f'dialog[open] [data-module-id="{i}"] .portal-reload-link').count(): print('   nicht da',page,n); continue
        ds=[]
        for k in range(8):
            q=f'[data-module-id="{i}"] .portal-reload-link'
            if k==0: pg.evaluate("s=>document.querySelector(s).scrollIntoView({block:'center'})",q); time.sleep(.3)
            t0=pg.evaluate("s=>document.querySelector(s).getBoundingClientRect().top",q); pg.evaluate("s=>{let e=document.querySelector(s);e.dispatchEvent(new Event('pointerdown',{bubbles:true}));e.click()}",q); time.sleep(.9)
            ds.append(round(pg.evaluate("s=>document.querySelector(s).getBoundingClientRect().top",q)-t0))
        ok(f'Neu laden bleibt stehen: {page} {n}',max(map(abs,ds))<=2,ds)
    # Spalte bleibt offen: Sprache, Stil, Neuladen
    top=lambda: pg.evaluate("document.querySelector('dialog[open] .portal-panel-content').scrollTop")
    y=top(); pg.reload(); time.sleep(.8); ok('offen nach Neuladen '+page,isopen() and abs(top()-y)<40,(y,isopen() and top()))
    for sel in('.portal-language-select select','.portal-stylechanger-select'):
        e=pg.locator('dialog[open] '+sel).first
        if not e.count(): print('   nicht da',page,sel); continue
        e.evaluate("e=>{e.dispatchEvent(new Event('pointerdown',{bubbles:true}));e.scrollIntoView({block:'center'})}"); time.sleep(.3); tp=lambda: pg.evaluate("s=>{let e=document.querySelector('dialog[open] '+s);return e?e.getBoundingClientRect().top:-1}",sel); y=tp(); vals=e.evaluate("e=>[...e.options].filter(o=>!o.selected).map(o=>o.value)"); vals=[x for x in vals if x]
        if not vals: print('   keine Auswahl',sel); continue
        pg.evaluate("([s,v])=>{let e=document.querySelector('dialog[open] '+s);e.value=v;e.dispatchEvent(new Event('change',{bubbles:true}))}",[sel,vals[0]]); time.sleep(2); pg.wait_for_load_state()
        ok(f'offen nach {sel} {page}',isopen() and abs(tp()-y)<60,(y,tp(),pg.evaluate('location.href'))); php(pg)
    sql("update phpbb_users set user_lang='en', user_style=1 where username='Demo'")
    pg.goto(B+'/index.php'); ok('sonst geschlossen',not isopen())
# Position am PC (Seite)
p2=dev(1300,700,WIN,False); login(p2); p2.goto(B+'/app.php/portal'); i=mid('random_topic'); q=f'[data-module-id="{i}"] .portal-reload-link'; p2.evaluate("s=>document.querySelector(s).scrollIntoView({block:'center'})",q); ds=[]
for k in range(6):
    t0=p2.evaluate("s=>document.querySelector(s).getBoundingClientRect().top",q); p2.evaluate("s=>document.querySelector(s).click()",q); time.sleep(.7); ds.append(round(p2.evaluate("s=>document.querySelector(s).getBoundingClientRect().top",q)-t0))
ok('PC: Knopf bleibt stehen',max(map(abs,ds))<=2,ds)
# Bilder wechseln automatisch
i=mid('random_images'); sql(f"replace into phpbb_config (config_name,config_value,is_dynamic) values('board3_random_images_interval_{i}','3',0)"); cc()
p2.goto(B+'/app.php/portal'); c=f'[data-module-id="{i}"] .portal-random-images'; p2.evaluate("s=>document.querySelector(s).scrollIntoView({block:'center'})",c); p2.mouse.move(650,5); time.sleep(.5)
J="s=>{let e=document.querySelector(s),i=e.querySelector('img');return [i&&i.src,e.offsetHeight,e.scrollHeight]}"
s=[]
for _ in range(5): s.append(p2.evaluate(J,c)); time.sleep(3.3)
ok('Bilder wechseln',len({x[0] for x in s})>1,s); ok('Hoehe bleibt',len({x[1] for x in s})==1 and all(x[2]<=x[1]+1 for x in s),[x[1:] for x in s]); p2.screenshot(path=TMP+'/ri.png')
p2.hover(c); time.sleep(1); x=p2.evaluate(J,c); time.sleep(5); ok('Pause mit der Maus',p2.evaluate(J,c)[0]==x[0])
p2.mouse.move(650,5); p2.evaluate('scrollTo(0,0)'); p2.evaluate("s=>{let e=document.querySelector(s).closest('.portal-module');e.style.marginTop='3000px'}",c); time.sleep(.5); x=p2.evaluate(J,c); time.sleep(5); ok('Pause ausserhalb',p2.evaluate(J,c)[0]==x[0])
cr=br.new_context(reduced_motion='reduce',viewport={'width':1300,'height':700}); p3=cr.new_page(); p3.goto(B+'/app.php/portal'); p3.evaluate("s=>document.querySelector(s)&&document.querySelector(s).scrollIntoView()",c); x=p3.evaluate(J,c); time.sleep(5); ok('keine Bewegung gewuenscht',p3.evaluate(J,c)[0]==x[0])
sql("update phpbb_config set config_value=0 where config_name like 'board3_random_images_interval%'"); cc(); print(R,errs[:6])
sys.exit(1 if R[1] else 0)
