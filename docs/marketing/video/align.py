import re,json,subprocess
s=open('/home/user/ksa-embassy-app/docs/marketing/demo-video-script-bn.md',encoding='utf-8').read().split('---\n',1)[1]
paras=[p for p in s.strip().split('\n\n') if p.strip()]
sents=[];pi=[]
for i,p in enumerate(paras):
    for x in re.split(r'(?<=[।?])\s*',p.strip()):
        if x: sents.append(x);pi.append(i)
out=subprocess.run(['ffmpeg','-i','vo.mp3','-af','silencedetect=noise=-35dB:d=0.28','-f','null','-'],capture_output=True,text=True).stderr
st=[float(x) for x in re.findall(r'silence_start: ([\d.]+)',out)]
en=[float(x) for x in re.findall(r'silence_end: ([\d.]+)',out)]
P=[(a,b) for a,b in zip(st,en)]
T=205.24
L=[len(x) for x in sents]
speech=T-sum(b-a for a,b in P)
rate=speech/sum(L)
pts=[(0,0)]+P+[(T,T)]
n=len(sents);m=len(pts)
def sil(i,j): return sum(b-a for a,b in pts[i+1:j])
INF=1e18
D=[[INF]*m for _ in range(n+1)];B=[[0]*m for _ in range(n+1)];D[0][0]=0
for k in range(1,n+1):
    for j in range(1,m):
        for i in range(j):
            if D[k-1][i]>=INF: continue
            dur=pts[j][0]-pts[i][1]-sil(i,j); exp=L[k-1]*rate
            c=(dur-exp)**2/(exp+0.5)
            gap=pts[j][1]-pts[j][0]
            c-=0.6*gap*(2 if k<n and pi[k]!=pi[k-1] else 1) if j<m-1 else 0
            if D[k-1][i]+c<D[k][j]: D[k][j]=D[k-1][i]+c;B[k][j]=i
j=m-1;res=[]
for k in range(n,0,-1):
    i=B[k][j];res.append((pts[i][1],pts[j][0]));j=i
res.reverse()
json.dump([{'i':k,'p':pi[k],'s':round(a,2),'e':round(b,2),'t':sents[k]} for k,(a,b) in enumerate(res)],open('timing.json','w'),ensure_ascii=False)
for k,(a,b) in enumerate(res): print(k,pi[k],round(a,1),round(b,1),round((b-a)/L[k],3),sents[k][:30])
