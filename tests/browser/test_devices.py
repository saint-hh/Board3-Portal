"""Leiste, Kopfzeile und Spalten auf neun Geraeten"""
from pw import *
reset()
for k,v in dict(board3_mobile_nav=1,board3_show_all_pages=2,board3_show_all_side=2,board3_mobile_post=1).items(): cfg(k,v)
S='()=>({cls:document.documentElement.className,bar:getComputedStyle(document.querySelector(".portal-bar")||document.body).display,head:!!document.querySelector("#portal-header")&&getComputedStyle(document.querySelector("#portal-header")).display,tabs:[...document.querySelectorAll(".portal-tab")].filter(e=>!e.hidden).length,left:!!document.querySelector("#portal-left")&&getComputedStyle(document.querySelector("#portal-left")).display,over:document.documentElement.scrollWidth-innerWidth,nav:getComputedStyle(document.querySelector("#page-header .navbar")).display})'
T=sql("select t.topic_id from phpbb_topics t where topic_visibility=1 and topic_status=0 order by topic_posts_approved desc limit 1"); F=sql("select forum_id from phpbb_topics where topic_id="+T)
print('Thema',T,'Forum',F)
for n,w,h,ua,t,app in(('iPhone',390,844,IPH,1,1),('iPad hoch',820,1180,IPAD,1,1),('iPad quer',1180,820,IPAD,1,1),('iPad Pro quer',1366,1024,IPAD,1,1),('Mac',1180,820,IPAD,0,0),('Windows Touch',1180,820,WIN,1,0),('Windows schmal Touch',820,820,WIN,1,0),('PC',1300,900,WIN,0,0),('PC schmal',650,900,WIN,0,1)):
    pg=dev(w,h,ua,bool(t))
    if not login(pg): time.sleep(1.2); login(pg)
    for u in('/app.php/portal','/index.php',f'/viewforum.php?f={F}',f'/viewtopic.php?t={T}'):
        pg.goto(B+u); s=pg.evaluate(S); php(pg)
        portal='portal' in u
        ok(f'{n} {u}',(s['bar']!='none' and s['head']!='none' and s['nav']=='none')==bool(app) and s['over']<=1 and (portal or s['tabs']==(2 if t and 'Windows' not in n else 0)) and (not portal or s['tabs']==(2 if w<=900 else 0)),s)
    pg.screenshot(path=TMP+f'/s_{n.replace(" ","_")}.png')
    pg.context.close()
print(R,errs[:5])
sys.exit(1 if R[1] else 0)
