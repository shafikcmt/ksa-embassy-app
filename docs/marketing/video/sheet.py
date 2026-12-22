from PIL import Image,ImageDraw
import sys
fs=sys.argv[2:]
W,H,C=640,360,3
S=Image.new('RGB',(W*C,(H+20)*((len(fs)+C-1)//C)),'black');d=ImageDraw.Draw(S)
for i,f in enumerate(fs):
    x,y=(i%C)*W,(i//C)*(H+20);S.paste(Image.open(f).convert('RGB').resize((W,H)),(x,y+20));d.text((x+5,y+4),f,fill='white')
S.save(sys.argv[1])
