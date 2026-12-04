const LOGO={"npoly":[[-0.51045,0.5],[-0.51045,-0.49851],[-0.15522,-0.49701],[-0.15522,-0.04478],[-0.29851,-0.04179],[-0.06269,0.23731],[0.17463,-0.04328],[0.03134,-0.04478],[0.03134,-0.27612],[0.2194,-0.49701],[0.51045,-0.49701],[0.51045,0.5],[0.18209,0.5],[0.1806,0.09701],[-0.16716,0.5]],"arrow":[[-0.06269,0.23731],[0.17463,-0.04328],[0.03134,-0.04478],[0.03134,-0.49701],[-0.15522,-0.49701],[-0.15522,-0.04478],[-0.29851,-0.04179]]};
(function(){
var host=document.getElementById('hv'),cv=document.getElementById('hc');if(!host||!cv||!window.THREE)return;
var T=THREE,r;try{r=new T.WebGLRenderer({canvas:cv,antialias:true,alpha:true})}catch(e){return}
function polyShape(pts,k,cx,cy){
  const s=new THREE.Shape();
  pts.forEach((p,i)=>{const x=(p[0]-(cx||0))*k,y=(p[1]-(cy||0))*k;i?s.lineTo(x,y):s.moveTo(x,y)});
  s.closePath();return s;
}

r.setPixelRatio(Math.min(devicePixelRatio,1.6));r.outputEncoding=T.sRGBEncoding;
var sc=new T.Scene(),cam=new T.PerspectiveCamera(32,1,.1,50);cam.position.set(0,0,9);
var dark=function(){return document.documentElement.getAttribute('data-theme')==='dark'};
var H=3.4,g=new T.Group();sc.add(g);
var nG=new T.ExtrudeGeometry(polyShape(LOGO.npoly,H),{depth:.5,bevelEnabled:true,bevelThickness:.06,bevelSize:.04,bevelSegments:3,curveSegments:1});nG.translate(0,0,-.25);
var nM=new T.MeshStandardMaterial({color:0x1d2f78,metalness:.35,roughness:.35});g.add(new T.Mesh(nG,nM));
var ac=LOGO.arrow.reduce(function(a,p){return[a[0]+p[0]/LOGO.arrow.length,a[1]+p[1]/LOGO.arrow.length]},[0,0]);
var ap=LOGO.arrow.map(function(p){return[ac[0]+(p[0]-ac[0])*.93,ac[1]+(p[1]-ac[1])*.93]});
var aG=new T.ExtrudeGeometry(polyShape(ap,H),{depth:.42,bevelEnabled:false,curveSegments:1});aG.translate(0,0,-.21);
var aM=new T.MeshBasicMaterial({color:0xffffff});g.add(new T.Mesh(aG,aM));
sc.add(new T.AmbientLight(0xffffff,.8));var l=new T.DirectionalLight(0xffffff,1.1);l.position.set(3,4,6);sc.add(l);
function theme(){nM.color.setHex(dark()?0x5b7cff:0x1d2f78);aM.color.setHex(dark()?0x0b1020:0xffffff)}theme();
new MutationObserver(theme).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
function size(){var w=host.clientWidth,h=host.clientHeight;r.setSize(w,h,false);cam.aspect=w/h;cam.updateProjectionMatrix()}size();addEventListener('resize',size);
var mx=0,my=0,tx=0,ty=0;host.addEventListener('pointermove',function(e){var b=host.getBoundingClientRect();tx=((e.clientX-b.left)/b.width-.5)*.8;ty=((e.clientY-b.top)/b.height-.5)*.5});
var vis=true;new IntersectionObserver(function(e){vis=e[0].isIntersecting}).observe(host);
var t0=performance.now();
function f(t){requestAnimationFrame(f);if(!vis||document.hidden)return;mx+=(tx-mx)*.06;my+=(ty-my)*.06;var s=(t-t0)/1000;g.rotation.y=Math.sin(s*.5)*.45+mx;g.rotation.x=-my+Math.sin(s*.35)*.06;g.position.y=Math.sin(s*.8)*.06;r.render(sc,cam)}
host.classList.add('live');requestAnimationFrame(f);
})();
