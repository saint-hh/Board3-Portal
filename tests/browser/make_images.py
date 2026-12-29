"""Bilder fuer die Dateianhaenge des Testboards, die Datenbank kennt nur ihre Namen."""
import os,subprocess
from pw import BOARD,DB
from PIL import Image,ImageDraw
rows=subprocess.run(['mariadb',DB,'-N','-e',"select physical_filename,mimetype from phpbb_attachments where physical_filename like '2\\_%'"],capture_output=True,text=True,check=True).stdout.split('\n')
for i,row in enumerate(filter(None,rows)):
    name,mime=row.split('\t'); path=f'{BOARD}/files/{name}'
    if not mime.startswith('image/'):
        open(path,'w').write('Test'); continue
    w,h=((640,420),(420,640),(800,450))[i%3]
    im=Image.new('RGB',(w,h),(40+i*30%200,110,190-i*20%150)); d=ImageDraw.Draw(im)
    d.ellipse((w*.2,h*.2,w*.8,h*.8),fill=(240,200-i*15,60)); d.text((20,20),f'Bild {i+1}',fill='white')
    im.save(path,'PNG')
