"""Lange Modulnamen im ACP und auf dem Portal"""
from pw import *
reset()
for k,v in dict(board3_mobile_nav=1,board3_show_all_pages=2,board3_show_all_side=2,board3_mobile_post=1).items(): cfg(k,v)
N='Globale Bekanntmachungen '*10
print(sql("select module_id,module_column from phpbb_portal_modules where module_classname like '%custom' or module_id in (1,18,13)"))
sql(f"update phpbb_portal_modules set module_name='{N.strip()}' where module_id in (1,18,13)"); cc()
J="()=>{let w=document.documentElement.clientWidth;return [document.documentElement.scrollWidth-w,[...document.querySelectorAll('#main *')].filter(e=>e.getBoundingClientRect().right>w+1).slice(0,6).map(e=>e.tagName+'#'+e.id+'.'+e.className+' '+Math.round(e.getBoundingClientRect().width))]}"
for w in(1300,1000,390):
    pg=ctx(w=w); login(pg); a=ACP(pg)
    for q in('mode=modules','mode=modules&view=mobile'):
        pg.goto(B+'/adm/index.php?sid=%s&i=-board3-portal-acp-portal_module&%s'%(a.sid,q)); z=pg.evaluate(J); a.go(q); o=pg.evaluate(J); ok(f'{w} {q}',z[0]<=0 and o[0]<=0,(z,o)); pg.screenshot(path=TMP+f'/l{w}{"m" if "view" in q else ""}.png',full_page=True)
    pg.goto(B+'/app.php/portal'); z=pg.evaluate("[document.documentElement.scrollWidth-innerWidth]"); ok(f'{w} Portal',z[0]<=0,z); pg.screenshot(path=TMP+f'/lp{w}.png')
print(R,errs[:3])
sys.exit(1 if R[1] else 0)
