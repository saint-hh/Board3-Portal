"""Ausgeblendete Foren, Registrierung und Titel der Module"""
from pw import *
reset()
for k,v in dict(board3_mobile_nav=1,board3_show_all_pages=2,board3_show_all_side=2,board3_mobile_post=1).items(): cfg(k,v)
pg=dev(390,844,IPH); login(pg); H=lambda: sql("select concat(user_id,':',forum_id) from phpbb_portal_feed_hide order by 1").split()
sql("delete from phpbb_portal_feed_hide")
pg.goto(B+'/app.php/portal/new'); pg.click('[data-portal-sheet=portal-sheet-filter]'); sw=pg.locator('dialog[open] input[name="show[]"]'); n=sw.count(); v=sw.nth(0).get_attribute('value'); sw.nth(0).uncheck(); pg.click('dialog[open] button[type=submit]'); time.sleep(1.5)
u=sql("select user_id from phpbb_users where username='Demo'"); ok('Forum ausgeblendet',H()==[f'{u}:{v}'],(H(),v)); ok('Anzeige im Filter',pg.locator('.portal-feed-filter.portal-active').count()==1)
pg.click('[data-portal-sheet=portal-sheet-filter]'); sw.nth(0).check(); pg.click('dialog[open] button[type=submit]'); time.sleep(1.5); ok('wieder an',H()==[],H())
g=dev(390,844,IPH); g.goto(B+'/app.php/portal/new'); ok('Gast',not php(g) and g.locator('.portal-feed').count()==1)
# Benutzer und Forum loeschen
open(BOARD+'/zz_t.php','w').write("""<?php define('IN_PHPBB',true);$phpbb_root_path='./';$phpEx='php';include 'common.php';$user->session_begin();$auth->acl($user->data);$user->setup();include 'includes/functions_user.php';include 'includes/functions_admin.php';
$id=user_add(['username'=>'Wegwerf','user_password'=>'x','user_email'=>'w@example.org','group_id'=>2,'user_type'=>USER_NORMAL]);echo $id?'neu ':'fehler ';
$db->sql_query("INSERT INTO phpbb_portal_feed_hide (user_id,forum_id) VALUES ($id,3)");user_delete('remove',[$id]);
$r=$db->sql_query("SELECT COUNT(*) c FROM phpbb_portal_feed_hide");echo $db->sql_fetchfield('c');""")
g.goto(B+'/zz_t.php'); ok('Registrieren und Loeschen',g.inner_text('body').strip()=='neu 0',g.inner_text('body')[:200]); import os; os.remove(BOARD+'/zz_t.php')
# Titel auf dem Handy
for w in(390,820,1300):
    q=dev(w,900,IPH if w<700 else WIN,w<700); q.goto(B+'/app.php/portal')
    bad=q.evaluate("()=>[...document.querySelectorAll('.portal-block-title')].filter(e=>{let b=e.closest('li').querySelector('.portal-collapse-button');if(!b||!b.offsetParent)return false;let r=document.createRange();r.selectNodeContents(e);return e.getBoundingClientRect().right-parseFloat(getComputedStyle(e).paddingRight)>b.getBoundingClientRect().left+1}).map(e=>e.textContent.trim())"); ok(f'Titel und Einklappen {w}',not bad,bad)
print(R,errs[:5])
sys.exit(1 if R[1] else 0)
