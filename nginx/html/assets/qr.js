/* Mini QR generator (byte mode, ECC M, v1-10, MIT-style, local). Dipakai untuk QR 2FA tanpa layanan pihak ketiga. */
(function(g){
var EXP=[],LOG=[],x=1,i;for(i=0;i<255;i++){EXP[i]=x;LOG[x]=i;x<<=1;if(x&256)x^=285}for(i=255;i<512;i++)EXP[i]=EXP[i-255];
function gm(a,b){return a&&b?EXP[LOG[a]+LOG[b]]:0}
function gen(n){var g=[1],i,j;for(i=0;i<n;i++){var h=[];for(j=0;j<=g.length;j++)h[j]=0;for(j=0;j<g.length;j++){h[j]^=g[j];h[j+1]^=gm(g[j],EXP[i])}g=h}return g}
function rs(d,n){var g=gen(n),r=[],i;for(i=0;i<n;i++)r[i]=0;d.forEach(function(b){var f=b^r.shift(),k;r.push(0);for(k=0;k<n;k++)r[k]^=gm(g[k+1],f)});return r}
var VT=[0,[10,[[1,16]]],[16,[[1,28]]],[26,[[1,44]]],[18,[[2,32]]],[24,[[2,43]]],[16,[[4,27]]],[18,[[4,31]]],[22,[[2,38],[2,39]]],[22,[[3,36],[2,37]]],[26,[[4,43],[1,44]]]];
var AP=[0,[],[6,18],[6,22],[6,26],[6,30],[6,34],[6,22,38],[6,24,42],[6,26,46],[6,28,50]];
function enc(text){var u=new TextEncoder().encode(text),n=u.length,v,cap,i,j;
 for(v=1;v<=10;v++){cap=0;VT[v][1].forEach(function(b){cap+=b[0]*b[1]});if(4+(v<10?8:16)+8*n<=cap*8)break}
 if(v>10)throw new Error('teks terlalu panjang');
 var bits=[];function put(x,l){for(var k=l-1;k>=0;k--)bits.push((x>>>k)&1)}
 put(4,4);put(n,v<10?8:16);u.forEach(function(b){put(b,8)});
 for(i=0;i<4&&bits.length<cap*8;i++)bits.push(0);while(bits.length%8)bits.push(0);
 var d=[];for(i=0;i<bits.length;i+=8){var b=0;for(j=0;j<8;j++)b=b*2+bits[i+j];d.push(b)}
 for(var p=0xEC;d.length<cap;p^=0xFD)d.push(p);
 var ec=VT[v][0],blocks=[],o=0;VT[v][1].forEach(function(b){for(var c=0;c<b[0];c++){blocks.push(d.slice(o,o+b[1]));o+=b[1]}});
 var ecs=blocks.map(function(b){return rs(b,ec)}),out=[],mx=Math.max.apply(null,blocks.map(function(b){return b.length}));
 for(i=0;i<mx;i++)blocks.forEach(function(b){if(i<b.length)out.push(b[i])});
 for(i=0;i<ec;i++)ecs.forEach(function(e){out.push(e[i])});
 return {v:v,cw:out}}
function build(v,cw){var n=17+4*v,M=[],F=[],y,x,i;for(y=0;y<n;y++){M.push(new Array(n).fill(0));F.push(new Array(n).fill(0))}
 function set(x,y,d){M[y][x]=d?1:0;F[y][x]=1}
 function finder(cx,cy){for(var dy=-4;dy<=4;dy++)for(var dx=-4;dx<=4;dx++){var xx=cx+dx,yy=cy+dy;if(xx>=0&&xx<n&&yy>=0&&yy<n){var d=Math.max(Math.abs(dx),Math.abs(dy));set(xx,yy,d!=2&&d!=4)}}}
 for(i=0;i<n;i++){set(6,i,i%2==0);set(i,6,i%2==0)}
 finder(3,3);finder(n-4,3);finder(3,n-4);
 var ap=AP[v],L=ap.length-1;ap.forEach(function(a,ia){ap.forEach(function(b,ib){if((ia==0&&ib==0)||(ia==0&&ib==L)||(ia==L&&ib==0))return;for(var dy=-2;dy<=2;dy++)for(var dx=-2;dx<=2;dx++)set(a+dx,b+dy,Math.max(Math.abs(dx),Math.abs(dy))!=1)})});
 function fmt(m){var r=m,k;for(k=0;k<10;k++)r=(r<<1)^((r>>>9)*0x537);var b=((m<<10)|r)^0x5412;function bt(i){return ((b>>>i)&1)==1}
  for(k=0;k<=5;k++)set(8,k,bt(k));set(8,7,bt(6));set(8,8,bt(7));set(7,8,bt(8));for(k=9;k<15;k++)set(14-k,8,bt(k));
  for(k=0;k<8;k++)set(n-1-k,8,bt(k));for(k=8;k<15;k++)set(8,n-15+k,bt(k));set(8,n-8,1)}
 fmt(0);
 if(v>=7){var r=v,k;for(k=0;k<12;k++)r=(r<<1)^((r>>>11)*0x1F25);var vb=(v<<12)|r;for(k=0;k<18;k++){var t=((vb>>>k)&1)==1,a=n-11+k%3,b=Math.floor(k/3);set(a,b,t);set(b,a,t)}}
 var idx=0,right,vert,j,up;
 for(right=n-1;right>=1;right-=2){if(right==6)right=5;for(vert=0;vert<n;vert++)for(j=0;j<2;j++){x=right-j;up=((right+1)&2)==0;y=up?n-1-vert:vert;if(!F[y][x]&&idx<cw.length*8){M[y][x]=(cw[idx>>>3]>>>(7-(idx&7)))&1;idx++}}}
 function mk(m){for(y=0;y<n;y++)for(x=0;x<n;x++)if(!F[y][x]){var f;switch(m){case 0:f=(x+y)%2==0;break;case 1:f=y%2==0;break;case 2:f=x%3==0;break;case 3:f=(x+y)%3==0;break;case 4:f=(Math.floor(x/3)+Math.floor(y/2))%2==0;break;case 5:f=x*y%2+x*y%3==0;break;case 6:f=(x*y%2+x*y%3)%2==0;break;default:f=((x+y)%2+x*y%3)%2==0}if(f)M[y][x]^=1}}
 function pen(){var s=0,i,j,t,run,a,b,c;for(i=0;i<n;i++)for(t=0;t<2;t++){run=1;for(j=1;j<n;j++){a=t?M[j][i]:M[i][j];b=t?M[j-1][i]:M[i][j-1];if(a==b){run++;if(run==5)s+=3;else if(run>5)s++}else run=1}}
  for(i=0;i<n-1;i++)for(j=0;j<n-1;j++){c=M[i][j];if(c==M[i][j+1]&&c==M[i+1][j]&&c==M[i+1][j+1])s+=3}
  var dk=0;for(i=0;i<n;i++)for(j=0;j<n;j++)dk+=M[i][j];return s+(Math.ceil(Math.abs(dk*20-n*n*10)/(n*n))-1)*10}
 var best=0,bp=1e9,m,p;for(m=0;m<8;m++){mk(m);fmt(m);p=pen();mk(m);if(p<bp){bp=p;best=m}}
 mk(best);fmt(best);return M}
g.qrMatrix=function(t){var q=enc(t);return build(q.v,q.cw)};
g.drawQR=function(el,text,sc){var M=g.qrMatrix(text),n=M.length,c=document.createElement('canvas'),s=sc||5,z=4,y,x;c.width=c.height=(n+2*z)*s;var ctx=c.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,c.width,c.height);ctx.fillStyle='#000';
 for(y=0;y<n;y++)for(x=0;x<n;x++)if(M[y][x])ctx.fillRect((x+z)*s,(y+z)*s,s,s);
 el=typeof el=='string'?document.getElementById(el):el;el.innerHTML='';el.appendChild(c);return c};
if(typeof module!='undefined')module.exports={qrMatrix:g.qrMatrix};
})(typeof window!='undefined'?window:globalThis);
