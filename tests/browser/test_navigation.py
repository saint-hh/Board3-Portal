"""Zurueck-Knopf, Kopfzeile, Stift, Zaehler und Neu"""
from pw import *
reset()
for k,v in dict(board3_mobile_nav=1,board3_show_all_pages=2,board3_show_all_side=2,board3_mobile_post=1).items(): cfg(k,v)
T=sql("select t.topic_id from phpbb_topics t where topic_visibility=1 and topic_status=0 order by topic_posts_approved desc limit 1"); F=sql("select forum_id from phpbb_topics where topic_id="+T)
sql(f"update phpbb_forums set forum_rules='Erste Regel<br>Zweite Regel mit Text' where forum_id={F}")
sql("delete from phpbb_topics_track; delete from phpbb_forums_track; update phpbb_users set user_lastmark=1 where username='Demo'"); cc()
pg=dev(390,844,IPH); ok('login',login(pg))
url=lambda: pg.evaluate('location.pathname+location.search+location.hash')
def tap(s): 
    pg.evaluate('s=>document.querySelector(s).click()',s); time.sleep(1.2); pg.wait_for_load_state(); time.sleep(.3)
BK='[data-portal-bar=back]'
# Zurueck: Portal > Thema
pg.goto(B+'/app.php/portal'); pg.evaluate('scrollTo(0,700)'); time.sleep(.4); y=pg.evaluate('scrollY')
pg.evaluate("t=>location.href='/viewtopic.php?t='+t",T); time.sleep(1.2); pg.wait_for_load_state()
ok('Zurueck statt Foren',pg.locator(BK).is_visible() and pg.locator('[data-portal-bar=index]').count()==0)
tap(BK); ok('Zurueck zum Portal',url()=='/app.php/portal' and abs(pg.evaluate('scrollY')-y)<30,(url(),pg.evaluate('scrollY'),y))
# Forum > Thema > Seite/Anker/Bearbeiten > zurueck
pg.goto(B+f'/viewforum.php?f={F}'); pg.goto(B+f'/viewtopic.php?t={T}'); P=sql(f"select max(post_id) from phpbb_posts where topic_id={T}")
pg.evaluate("p=>location.hash='p'+p",P); time.sleep(.4)
pg.goto(B+f'/viewtopic.php?p={P}#p{P}'); pg.goto(B+f'/posting.php?mode=reply&t={T}'); pg.goto(B+f'/viewtopic.php?t={T}&view=print'.replace('&view=print','&start=0'))
tap(BK); ok('Blaettern, Anker und Schreiben zaehlen nicht',url().startswith(f'/viewforum.php?f={F}'),url())
tap(BK); ok('weiter zurueck',url()=='/app.php/portal',url())
# ohne vorherige Seite
q=pg.context.new_page(); q.goto(B+f'/viewtopic.php?t={T}'); q.evaluate("document.querySelector('[data-portal-bar=back]').click()"); time.sleep(1.5); qu=q.evaluate('location.href'); ok('ohne vorherige Seite ins Forum',f'viewforum.php?f={F}' in qu,qu); q.close()
# Neu laden zaehlt nicht doppelt
pg.goto(B+'/index.php'); pg.goto(B+f'/viewtopic.php?t={T}'); pg.reload(); pg.reload(); tap(BK); ok('nach Neuladen',url()=='/index.php',url())
# hin und her
pg.go_forward(); time.sleep(.6); tap(BK); ok('vor und zurueck',url()=='/index.php',url())
# Kopfzeile / Titel / Regeln
pg.goto(B+f'/viewforum.php?f={F}'); h=pg.inner_text('#portal-header'); ok('Kopf Forum',pg.locator('.portal-header-text strong').inner_text() and not pg.locator('h2.forum-title').is_visible(),h); print('  ',repr(h))
ok('Regeln zu',pg.locator('.portal-rules-button').is_visible() and not pg.locator('text=Zweite Regel').is_visible()); pg.click('.portal-rules-button'); ok('Regeln auf',pg.locator('text=Zweite Regel').is_visible()); pg.screenshot(path=TMP+'/r1.png')
# Listen: ungelesen und Datum
u=pg.evaluate("[...document.querySelectorAll('.topiclist.topics li.row')].map(l=>[!!l.querySelector('a.unread'),(l.querySelector('a.topictitle')||{}).search])"); ok('ungelesene Themen',any(a for a,_ in u) and all((('view=unread' in b)==a) for a,b in u),u[:4])
d=pg.evaluate("[...document.querySelectorAll('.topiclist.topics li.row time')].map(e=>[e.textContent,e.title])"); ok('kurzes Datum',all(len(a)<13 for a,b in d),d[:3]); print('  ',d[:3])
t0=sql(f"select topic_title from phpbb_topics where topic_id={T}"); sql(f"update phpbb_topics set topic_title='Ein sehr langer Titel, der garantiert nicht in eine Kopfzeile auf dem Handy passt' where topic_id={T}"); pg.goto(B+f'/viewtopic.php?t={T}'); ok('langer Titel bleibt',pg.locator('h2.topic-title').is_visible()); sql(f"update phpbb_topics set topic_title='{t0}' where topic_id={T}")
# Zaehler
def count(): time.sleep(.9); b=pg.locator('[data-portal-bar=feed] .portal-count'); return int(b.inner_text()) if b.is_visible() else 0
pg.goto(B+'/index.php'); c1=count(); U=sql(f"select topic_id from phpbb_topics t where topic_visibility=1 and topic_posts_approved<3 and topic_id<>{T} and topic_id not in (select topic_id from phpbb_topics_track where user_id=2) order by topic_id desc limit 1"); pg.goto(B+f'/viewtopic.php?t={U}'); c2=count(); ok('Zaehler nach dem Lesen',c2==c1-1,(c1,c2))
n=[]; pg.on('request',lambda r:n.append(r.url) if 'count' in r.url else None)
pg.evaluate("()=>{let k=Object.keys(sessionStorage).find(k=>k.includes('_count_'));let v=JSON.parse(sessionStorage[k]);v.time-=15000;sessionStorage[k]=JSON.stringify(v);document.dispatchEvent(new Event('visibilitychange'))}"); time.sleep(.5); a=len(n); pg.evaluate("document.dispatchEvent(new Event('visibilitychange'))"); time.sleep(.4); ok('Zaehler bei Rueckkehr',a==1 and len(n)==1,(a,len(n)))
# Neu: Reiter merken
pg.goto(B+'/app.php/portal/new'); tabs=pg.evaluate("[...document.querySelectorAll('.portal-feed-tabs a')].map(a=>a.dataset.portalTab)"); print('  ',tabs)
ok('Zaehler am Reiter',pg.locator('.portal-feed-tabs [data-portal-unread]').count()==1)
last=tabs[-1]; pg.goto(B+'/app.php/portal/new/'+last); time.sleep(.4)
v=pg.evaluate("()=>{let a=document.querySelector('.portal-feed-tabs .portal-active').getBoundingClientRect(),b=document.querySelector('.portal-feed-tabs').getBoundingClientRect();return a.left>=b.left-1&&a.right<=b.right+1}"); ok('Reiter ganz sichtbar',v)
pg.goto(B+'/index.php'); tap('[data-portal-bar=feed]'); ok('Reiter gemerkt',url().endswith('/portal/new/'+last),url())
# Position nach Nachladen
pg.goto(B+'/app.php/portal/new/all' if 'all' in tabs else B+'/app.php/portal/new'); m=pg.locator('.portal-feed-more').count()
if m:
    for _ in range(3): pg.evaluate('scrollTo(0,document.body.scrollHeight)'); time.sleep(.7)
    k=pg.locator('.portal-card').count(); pg.evaluate("document.querySelectorAll('.portal-card')[%d].scrollIntoView()"%(k-3)); time.sleep(.4); y=pg.evaluate('scrollY'); pg.evaluate("document.querySelectorAll('a.portal-card-body')[%d].click()"%(k-3)); time.sleep(1.2); tap(BK); time.sleep(1.5); ok('Position in Neu',abs(pg.evaluate('scrollY')-y)<60,(k,pg.locator('.portal-card').count(),y,pg.evaluate('scrollY'),url()))
else: print('   keine weitere Seite')
# Stift: Antwort
pg.goto(B+f'/viewtopic.php?t={T}'); pg.click('.portal-new-topic'); pg.wait_for_selector('dialog[open] textarea'); time.sleep(1); pg.fill('dialog[open] textarea','Antwort mit dem Stift'); pg.screenshot(path=TMP+'/r2.png'); pg.click('dialog[open] .portal-button'); pg.wait_for_url('**#p*',timeout=9000); time.sleep(.5); ok('Antwort erscheint im Thema','Antwort mit dem Stift' in pg.inner_text('#page-body'),url()); 
tap(BK); ok('Zurueck nach der Antwort','viewtopic' not in url(),url())
# Stift: neues Thema
pg.goto(B+f'/viewforum.php?f={F}'); pg.click('.portal-new-topic'); pg.wait_for_selector('dialog[open] textarea'); time.sleep(1); ok('kein Forum zur Auswahl',pg.locator('dialog[open] select').count()==0); pg.screenshot(path=TMP+'/r3.png'); pg.fill('dialog[open] input[type=text]','Thema mit dem Stift'); pg.fill('dialog[open] textarea','Inhalt'); pg.click('dialog[open] .portal-button'); pg.wait_for_url('**/viewtopic*',timeout=9000); ok('neues Thema','Thema mit dem Stift' in pg.inner_text('body') and sql("select forum_id from phpbb_topics order by topic_id desc limit 1")==F,url())
# gesperrt: kein Stift
sql(f"update phpbb_topics set topic_status=1 where topic_id={T}"); pg.goto(B+f'/viewtopic.php?t={T}'); ok('gesperrt ohne Stift',pg.locator('.portal-new-topic').count()==0); sql(f"update phpbb_topics set topic_status=0 where topic_id={T}")
g=dev(390,844,IPH); g.goto(B+f'/viewtopic.php?t={T}'); ok('Gast ohne Stift',g.locator('.portal-new-topic').count()==0 and g.locator(BK).is_visible())
# PC unveraendert
p2=dev(1300,900,WIN,False); login(p2); p2.goto(B+f'/viewforum.php?f={F}'); u=p2.evaluate("[...document.querySelectorAll('.topiclist.topics a.topictitle')].map(a=>a.search)"); ok('PC: Links und Titel wie immer',all('unread' not in x for x in u) and p2.locator('h2.forum-title').is_visible() and p2.locator('.portal-rules-button').count()==0 and p2.locator('text=Zweite Regel').is_visible())
print(R,errs[:5])
sys.exit(1 if R[1] else 0)
