/**
 * WebGL Object — renders each [data-webgl] element with Three.js.
 *
 * Presets: glass (refractive MeshPhysicalMaterial), metal, sphere, particles.
 * Guards: viewport-only render loop, pause when tab hidden, prefers-reduced-motion
 * (single static frame), no-WebGL / no-THREE fallback (poster or CSS gradient),
 * DPR + FPS caps, and dispose when the node leaves the DOM.
 */
(function () {
	'use strict';

	var THREE = window.THREE;
	var REDUCE = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// Classic Ashima/McEwen simplex noise (3D), injected into the vertex shader.
	var SIMPLEX = [
		'vec4 permute(vec4 x){return mod(((x*34.0)+1.0)*x,289.0);}',
		'vec4 taylorInvSqrt(vec4 r){return 1.79284291400159-0.85373472095314*r;}',
		'float snoise(vec3 v){',
		'  const vec2 C=vec2(1.0/6.0,1.0/3.0); const vec4 D=vec4(0.0,0.5,1.0,2.0);',
		'  vec3 i=floor(v+dot(v,C.yyy)); vec3 x0=v-i+dot(i,C.xxx);',
		'  vec3 g=step(x0.yzx,x0.xyz); vec3 l=1.0-g; vec3 i1=min(g.xyz,l.zxy); vec3 i2=max(g.xyz,l.zxy);',
		'  vec3 x1=x0-i1+1.0*C.xxx; vec3 x2=x0-i2+2.0*C.xxx; vec3 x3=x0-1.0+3.0*C.xxx;',
		'  i=mod(i,289.0);',
		'  vec4 p=permute(permute(permute(i.z+vec4(0.0,i1.z,i2.z,1.0))+i.y+vec4(0.0,i1.y,i2.y,1.0))+i.x+vec4(0.0,i1.x,i2.x,1.0));',
		'  float n_=1.0/7.0; vec3 ns=n_*D.wyz-D.xzx;',
		'  vec4 j=p-49.0*floor(p*ns.z*ns.z);',
		'  vec4 x_=floor(j*ns.z); vec4 y_=floor(j-7.0*x_);',
		'  vec4 x=x_*ns.x+ns.yyyy; vec4 y=y_*ns.x+ns.yyyy; vec4 h=1.0-abs(x)-abs(y);',
		'  vec4 b0=vec4(x.xy,y.xy); vec4 b1=vec4(x.zw,y.zw);',
		'  vec4 s0=floor(b0)*2.0+1.0; vec4 s1=floor(b1)*2.0+1.0; vec4 sh=-step(h,vec4(0.0));',
		'  vec4 a0=b0.xzyw+s0.xzyw*sh.xxyy; vec4 a1=b1.xzyw+s1.xzyw*sh.zzww;',
		'  vec3 p0=vec3(a0.xy,h.x); vec3 p1=vec3(a0.zw,h.y); vec3 p2=vec3(a1.xy,h.z); vec3 p3=vec3(a1.zw,h.w);',
		'  vec4 norm=taylorInvSqrt(vec4(dot(p0,p0),dot(p1,p1),dot(p2,p2),dot(p3,p3)));',
		'  p0*=norm.x; p1*=norm.y; p2*=norm.z; p3*=norm.w;',
		'  vec4 m=max(0.6-vec4(dot(x0,x0),dot(x1,x1),dot(x2,x2),dot(x3,x3)),0.0); m=m*m;',
		'  return 42.0*dot(m*m,vec4(dot(p0,x0),dot(p1,x1),dot(p2,x2),dot(p3,x3)));',
		'}'
	].join('\n');

	// ---- Full-screen shader presets (fragment shader on a quad) ----
	var QUAD_VS = 'varying vec2 vUv; void main(){ vUv = uv; gl_Position = vec4(position.xy, 0.0, 1.0); }';

	var FRAG_HEAD = [
		'precision highp float;',
		'varying vec2 vUv;',
		'uniform float uTime; uniform vec2 uResolution; uniform vec2 uMouse;',
		'uniform float uScroll; uniform vec3 uColorA; uniform vec3 uColorB;',
		'uniform float uP1; uniform float uP2; uniform float uP3;',
		'uniform sampler2D uTexture; uniform float uHasTex;',
		'uniform sampler2D uTexB; uniform float uProgress;',
		// uPoint: the pointer in uv (0..1, y up), quick to follow; uPointerOn eases to 1 while it moves over the element.
		'uniform vec2 uPoint; uniform float uPointerOn; uniform float uTexAspect;'
	].join('\n');

	// Image effects: map the canvas uv onto the picture like CSS object-fit: cover.
	var COVER = 'vec2 coverUV(vec2 uv){float ra=uResolution.x/uResolution.y;float ta=max(uTexAspect,0.01);' +
		'vec2 sc=ra>ta?vec2(1.0,ta/ra):vec2(ra/ta,1.0);return (uv-0.5)*sc+0.5;}' +
		'vec3 pic(vec2 uv){return uHasTex>0.5?texture2D(uTexture,coverUV(uv)).rgb:mix(uColorA,uColorB,uv.y);}';
	var FBM4 = 'float fbm4(vec3 q){float f=0.0,a=0.5;for(int i=0;i<4;i++){f+=a*snoise(q);q*=2.02;a*=0.5;}return f;}';
	var DROPS = 12; // Ripple image: how many rings can run at once.

	var FBM = 'float fbm(vec3 q){float f=0.0,a=0.5;for(int i=0;i<5;i++){f+=a*snoise(q);q*=2.0;a*=0.5;}return f;}';

	var FRAG = {
		gradient_mesh:
			'void main(){vec2 p=vUv;float t=uTime*(0.1+uP1*0.5);vec2 m=uMouse*0.15;' +
			'float a=0.5+0.5*sin(t+p.x*3.0+m.x);float b=0.5+0.5*sin(t*1.3+p.y*3.0+m.y);' +
			'float c=0.5+0.5*sin(t*0.7+(p.x+p.y)*2.5);vec3 col=mix(uColorA,uColorB,a);' +
			'col=mix(col,uColorB,b*0.5);col=mix(col,uColorA,c*0.35);' +
			'float g=fract(sin(dot(p,vec2(12.9898,78.233)))*43758.5453);col+=(g-0.5)*uP2;' +
			'gl_FragColor=vec4(col,1.0);}',
		plasma: SIMPLEX + FBM +
			'void main(){vec2 p=(vUv-0.5);p.x*=uResolution.x/uResolution.y;float s=uP1;' +
			'float t=uTime*(0.1+uP2*0.4);float n=fbm(vec3(p*s,t));' +
			'n=pow(0.5+0.5*n,mix(1.0,3.0,uP3));gl_FragColor=vec4(mix(uColorA,uColorB,n),1.0);}',
		aurora: SIMPLEX + FBM +
			'void main(){vec2 p=vUv;float t=uTime*(0.1+uP2*0.3);float warp=fbm(vec3(p*2.0,t));' +
			'float v=sin((p.y*uP1+warp)*3.1415);v=smoothstep(1.0-uP3,1.0,abs(v));' +
			'gl_FragColor=vec4(mix(uColorA,uColorB,p.y)*v,1.0);}',
		fluid: SIMPLEX +
			'void main(){vec2 p=vUv;vec2 m=uMouse*0.5;float t=uTime*0.2;' +
			'vec2 q=p+0.1*vec2(snoise(vec3(p*3.0+m,t)),snoise(vec3(p*3.0-m,t+5.0)));' +
			'float n=snoise(vec3(q*4.0,t))*(0.5+uP2);n=mix(n,n*0.5,uP1);' +
			'gl_FragColor=vec4(mix(uColorA,uColorB,0.5+0.5*n),1.0);}',
		dots: SIMPLEX +
			'void main(){float density=uP1;vec2 g=vUv*density;vec2 cell=fract(g)-0.5;' +
			'float field=0.5+0.5*snoise(vec3(floor(g)/max(density,1.0)*3.0,uTime*0.2));' +
			'float radius=mix(field,0.5,uP3)*uP2*0.5;float d=length(cell);' +
			'float dt=smoothstep(radius,radius-0.05,d);gl_FragColor=vec4(mix(uColorA,uColorB,dt),1.0);}',
		image_distort: SIMPLEX +
			'void main(){vec2 p=vUv;float amt=uP1;' +
			'vec2 flow=vec2(snoise(vec3(p*4.0,uTime*0.3)),snoise(vec3(p*4.0+10.0,uTime*0.3)));' +
			'vec2 uv=p+flow*amt*0.1;' +
			'gl_FragColor=vec4(uHasTex>0.5?texture2D(uTexture,uv).rgb:mix(uColorA,uColorB,p.y),1.0);}',
		// Cross-fade uTexture (current) → uTexB (next) by uProgress 0..1, with a style chosen by uP2
		// (0 fade, 1 ripple, 2 liquid dissolve, 3 displace, 4 wave) and strength uP1.
		image_transition: SIMPLEX +
			'void main(){vec2 p=vUv;float pr=clamp(uProgress,0.0,1.0);float st=uP2;float str=uP1;vec3 col;' +
			'if(st<0.5){' +
				'col=mix(texture2D(uTexture,p).rgb,texture2D(uTexB,p).rgb,smoothstep(0.0,1.0,pr));' +
			'}else if(st<1.5){' + // ripple — radial wave distortion while it crossfades
				'vec2 c=p-0.5;float d=length(c);float amp=str*0.06*sin(pr*3.14159);' +
				'vec2 uv=p+normalize(c+0.0001)*sin(d*40.0-pr*26.0)*amp;' +
				'col=mix(texture2D(uTexture,uv).rgb,texture2D(uTexB,uv).rgb,smoothstep(0.0,1.0,pr));' +
			'}else if(st<2.5){' + // liquid dissolve — noise threshold reveal with an edge glow
				'float n=snoise(vec3(p*5.0,0.0))*0.5+0.5;float e=0.12;float m=smoothstep(n-e,n+e,pr);' +
				'col=mix(texture2D(uTexture,p).rgb,texture2D(uTexB,p).rgb,m);' +
				'float g=1.0-abs(pr-n)/e;col+=max(0.0,g)*0.12*str;' +
			'}else if(st<3.5){' + // displace — opposing noise flow on each image
				'vec2 fl=vec2(snoise(vec3(p*5.0,0.0)),snoise(vec3(p*5.0+9.0,0.0)));float amp=str*0.3*sin(pr*3.14159);' +
				'vec3 a=texture2D(uTexture,p+fl*amp).rgb;vec3 b=texture2D(uTexB,p-fl*amp).rgb;' +
				'col=mix(a,b,smoothstep(0.0,1.0,pr));' +
			'}else{' + // wave — wavy left→right sweep
				'float wob=sin(p.y*18.0+pr*6.2831)*0.06*str;float x=p.x+wob;' +
				'float m=smoothstep(x-0.08,x+0.08,pr*1.16-0.08);' +
				'col=mix(texture2D(uTexture,p).rgb,texture2D(uTexB,p).rgb,m);' +
			'}gl_FragColor=vec4(col,1.0);}',

		// Pixel Grid Glow: a grid of square pixels; slow waves of light roll across it, a few pixels twinkle, and the
		// pointer lights the pixels around it. uP1 pixel size (px), uP2 glow, uP3 speed.
		pixel_glow: SIMPLEX +
			'void main(){float ar=uResolution.x/uResolution.y;float cs=max(uP1,4.0);vec2 fc=vUv*uResolution;' +
			'vec2 cell=floor(fc/cs);vec2 f=fract(fc/cs)-0.5;float sq=max(abs(f.x),abs(f.y));' +
			'float body=1.0-smoothstep(0.36,0.42,sq);float t=uTime*(0.1+uP3*0.8);' +
			'vec2 cc=(cell+0.5)*cs/uResolution;' +
			'float n=snoise(vec3(cc*vec2(ar,1.0)*2.2,t*0.6))*0.5+0.5;float wave=pow(n,3.0);' +
			'float h=fract(sin(dot(cell,vec2(12.9898,78.233)))*43758.5453);' +
			'float tw=pow(max(0.0,sin(t*3.0+h*62.83)),14.0)*step(0.86,h);' +
			'vec2 d=(cc-uPoint)*vec2(ar,1.0);float halo=exp(-dot(d,d)*22.0)*uPointerOn;' +
			'float lit=clamp(wave*0.95+tw+halo,0.0,1.0)*uP2*1.4;' +
			'vec3 col=mix(uColorA*0.16,uColorB,clamp(lit,0.0,1.0))*body;' +
			'col+=uColorB*exp(-sq*sq*10.0)*lit*0.3;' +
			'gl_FragColor=vec4(col,1.0);}',

		// Black Hole: a dark core with a glowing, spinning disc of gas (tilted, brighter on the side that turns toward
		// you), a thin photon ring, and the stars behind it bent around the edge. uP1 size, uP2 spin, uP3 disc glow.
		black_hole: SIMPLEX +
			'void main(){float ar=uResolution.x/uResolution.y;vec2 p=(vUv-0.5)*vec2(ar,1.0);' +
			'p-=(uPoint-0.5)*vec2(ar,1.0)*0.05*uPointerOn;' +
			'float r=length(p);float rs=uP1;vec2 dir=p/max(r,1e-4);' +
			'vec2 q=p-dir*(rs*rs*1.7/max(r,1e-4));' +
			'vec2 sg=q*34.0;vec2 si=floor(sg);vec2 sf=fract(sg)-0.5;' +
			'float h=fract(sin(dot(si,vec2(127.1,311.7)))*43758.5453);' +
			'vec2 so=vec2(fract(h*13.1),fract(h*7.7))-0.5;' +
			'float star=step(0.93,h)*smoothstep(0.1,0.0,length(sf-so*0.6))*(0.6+0.4*sin(uTime*1.7+h*40.0));' +
			'vec3 col=vec3(star)+mix(uColorA,uColorB,0.6)*0.07*(snoise(vec3(q*1.6,uTime*0.02))*0.5+0.5);' +
			'float t=uTime*(0.15+uP2*1.4);' +
			'vec2 dp=vec2(p.x,p.y*3.2);float dr=length(dp);float ang=atan(dp.y,dp.x);' +
			'float a2=ang+t*rs/max(dr,1e-3)*2.0;' +
			'float streak=snoise(vec3(cos(a2)*3.0,sin(a2)*3.0,dr*16.0))*0.5+0.5;' +
			'float ring=smoothstep(rs*1.1,rs*1.45,dr)*(1.0-smoothstep(rs*1.9,rs*4.4,dr));' +
			'vec3 disc=mix(uColorB,mix(uColorA,vec3(1.0),0.35),smoothstep(rs*3.6,rs*1.2,dr))*(0.35+1.3*streak);' +
			'disc*=0.55+0.9*(0.5+0.5*cos(ang));' +
			'float hz=smoothstep(rs*0.97,rs*1.03,r);' +
			'float b2=atan(p.y,p.x)+t*0.8;float back=snoise(vec3(cos(b2)*2.0,sin(b2)*2.0,r*10.0))*0.5+0.5;' +
			'float arc=exp(-pow((r-rs*1.32)/(rs*0.2),2.0))*(0.4+0.8*back);' +
			'col+=mix(uColorA,uColorB,0.3)*arc*uP3*0.8;' +
			'col+=mix(uColorA,vec3(1.0),0.6)*exp(-pow((r-rs*1.06)/(rs*0.035),2.0))*uP3;' +
			'col*=hz;' +
			'col+=disc*ring*uP3*1.5*(p.y<0.0?1.0:hz);' +
			'col=1.0-exp(-col*1.4);gl_FragColor=vec4(col,1.0);}',

		// Clouds: three layers of soft clouds drifting across a sky, the near ones faster (a little parallax with the
		// pointer). Colour A is the sky, Colour B tints the shadowed undersides. uP1 cover, uP2 drift, uP3 softness.
		clouds: SIMPLEX + FBM4 +
			'void main(){float ar=uResolution.x/uResolution.y;vec2 p=vUv;vec2 q=vec2(p.x*ar,p.y);' +
			'float t=uTime*(0.015+uP2*0.1);vec2 m=(uPoint-0.5)*0.06*uPointerOn;' +
			'vec3 col=mix(mix(uColorA,vec3(1.0),0.5),uColorA,smoothstep(0.0,1.0,p.y));' +
			'float th=0.7-uP1*0.4;float soft=0.06+uP3*0.3;' +
			'for(int i=0;i<3;i++){float fi=float(i);float sc=1.3+fi*0.8;' +
			'vec2 uv=q*sc+vec2(t*(1.0+fi*0.9),0.0)+m*(1.0+fi*1.5)+fi*7.3;' +
			'float n=fbm4(vec3(uv,t*0.4+fi*3.0))*0.5+0.5;n+=(p.y-0.5)*0.12;' +
			'float d=smoothstep(th,th+soft,n);' +
			'float core=smoothstep(th+soft*0.6,th+soft+0.3,n);' +
			'vec3 cc=mix(vec3(1.0),mix(uColorB,vec3(0.78),0.45),core*0.75);' +
			'col=mix(col,cc*(0.9+fi*0.05),d*(0.6+fi*0.18));}' +
			'gl_FragColor=vec4(col,1.0);}',

		// Fluid image: the picture is pushed around by a velocity field (uField, drawn by the pointer, see makeFluid).
		// uP1 strength.
		image_fluid: COVER +
			'uniform sampler2D uField;' +
			'void main(){vec2 v=(texture2D(uField,vUv).xy-0.5)*4.0;vec2 off=v*0.11*uP1;' +
			'float a=length(off);vec2 uv=vUv-off;' +
			'vec3 col=vec3(pic(uv+off*0.12).r,pic(uv).g,pic(uv-off*0.12).b);' +
			'col+=a*0.25;gl_FragColor=vec4(col,1.0);}',

		// Smear image: the pointer drags the picture behind it into a soft motion blur that settles again. The same
		// velocity field as the fluid (barely carried along, so it stays a streak, not a swirl); each pixel is averaged
		// along the field's direction, nearest samples weighted most. uP1 strength.
		image_smear: COVER +
			'uniform sampler2D uField;' +
			'void main(){vec2 v=(texture2D(uField,vUv).xy-0.5)*4.0;vec2 d=v*0.1*uP1;' +
			'if(dot(d,d)<1e-7){gl_FragColor=vec4(pic(vUv),1.0);return;}' +
			'float j=fract(sin(dot(gl_FragCoord.xy,vec2(12.9898,78.233)))*43758.5453);' +
			'vec3 c=vec3(0.0);float wt=0.0;' +
			'for(int i=0;i<24;i++){float f=(float(i)+j)/24.0;float w=1.0-f*0.75;c+=pic(vUv-d*(0.1+f))*w;wt+=w;}' +
			'gl_FragColor=vec4(c/wt,1.0);}',

		// Ripple image: up to DROPS rings (uDrops: x, y, start time, amplitude) push the pixels outward as they spread.
		// uP1 strength, uP2 ring size, uP3 speed.
		image_ripple: COVER +
			'uniform vec4 uDrops[' + DROPS + '];' +
			'void main(){float ar=uResolution.x/uResolution.y;vec2 off=vec2(0.0);float shade=0.0;' +
			'float wl=0.025+uP2*0.06;float sp=0.18+uP3*0.4;' +
			'for(int i=0;i<' + DROPS + ';i++){vec4 d=uDrops[i];if(d.w<=0.0){continue;}float age=uTime-d.z;' +
			'if(age<0.0||age>5.0){continue;}vec2 dv=(vUv-d.xy)*vec2(ar,1.0);float dist=length(dv);' +
			'float x=dist-age*sp;float env=exp(-x*x/(wl*wl*2.5))*exp(-age*1.1)*d.w;' +
			'float w=sin(x/wl*6.2831)*env;off+=(dv/max(dist,1e-4))*w;shade+=w;}' +
			'vec2 uv=vUv-off*vec2(1.0/ar,1.0)*0.035*uP1;' +
			'vec3 col=pic(uv)+shade*0.07*uP1;gl_FragColor=vec4(col,1.0);}',

		// Halftone image: the picture redrawn as a rotated grid of dots, big where it is bright (photo colours on
		// black) or where it is dark (ink on paper). The pointer shows the real photo in a soft lens.
		// uP1 dot size (px), uP2 0 photo / 1 ink, uP3 pulse; uLens lens width (px).
		image_halftone: COVER +
			'uniform float uLens;' +
			'void main(){float cs=max(uP1,3.0);vec2 fc=vUv*uResolution;float an=0.5236;' +
			'mat2 R=mat2(cos(an),-sin(an),sin(an),cos(an));vec2 g=R*fc/cs;vec2 cell=floor(g)+0.5;vec2 f=g-cell;' +
			'vec2 cuv=((cell*cs)*R)/uResolution;vec3 s=pic(cuv);float L=dot(s,vec3(0.299,0.587,0.114));' +
			'float pulse=1.0+uP3*0.14*sin(uTime*1.6+(cuv.x+cuv.y)*9.0);float d=length(f);float aa=1.2/cs;vec3 col;' +
			'if(uP2<0.5){float rad=sqrt(L)*0.56*pulse;float k=1.0-smoothstep(rad-aa,rad+aa,d);col=mix(vec3(0.03),s*1.12,k);}' +
			'else{float rad=sqrt(1.0-L)*0.6*pulse;float k=1.0-smoothstep(rad-aa,rad+aa,d);col=mix(uColorB,uColorA,k);}' +
			'if(uLens>0.0){float dp=length((vUv-uPoint)*uResolution);' +
			'float lens=(1.0-smoothstep(uLens*0.35,uLens*0.5,dp))*uPointerOn;col=mix(col,pic(vUv),lens);}' +
			'gl_FragColor=vec4(col,1.0);}'
	};

	var IMAGE_FX = ['image_fluid', 'image_smear', 'image_ripple', 'image_halftone'];
	function isImageFx(p) { return IMAGE_FX.indexOf(p) >= 0; }

	function isShaderPreset(p) { return FRAG.hasOwnProperty(p); }

	// ---- Image Particles: an image sampled into a grid of coloured points (a 3D THREE.Points
	// cloud) that drift and SCATTER away from the cursor. Not a full-screen quad — a real 3D path. ----
	var PARTICLE_VS = [
		'attribute vec3 aColor; attribute float aSeed;',
		'uniform float uTime, uSize, uRepel, uRadius, uJitter, uDrift, uDpr;',
		'uniform vec2 uMouse;',
		'varying vec3 vColor;',
		'void main(){',
		'  vColor = aColor;',
		'  vec3 p = position;',
		'  float ph = aSeed * 6.2831853;',
		'  p.z += sin(uTime*0.7 + ph) * uJitter * 3.0;',              // idle shimmer in depth
		'  p.x += sin(uTime*uDrift + ph) * uJitter;',
		'  p.y += cos(uTime*uDrift*0.9 + ph*1.3) * uJitter;',
		'  vec2 d = p.xy - uMouse;',                                    // cursor repel (plane space)
		'  float dist = length(d);',
		'  if (dist < uRadius) {',
		'    float f = 1.0 - dist/uRadius; f = f*f;',
		'    p.xy += normalize(d + vec2(1e-4)) * f * uRepel;',
		'    p.z  += f * uRepel * 1.5;',
		'  }',
		'  vec4 mv = modelViewMatrix * vec4(p, 1.0);',
		'  gl_Position = projectionMatrix * mv;',
		'  gl_PointSize = uSize * uDpr * (2.0 / max(0.1, -mv.z));',
		'}'
	].join('\n');
	var PARTICLE_FS = [
		'precision highp float;',
		'varying vec3 vColor;',
		'void main(){',
		'  vec2 c = gl_PointCoord - 0.5;',
		'  float a = 1.0 - smoothstep(0.32, 0.5, length(c));',        // round soft point (edge0 < edge1)',
		'  if (a < 0.02) discard;',
		'  gl_FragColor = vec4(vColor, a);',
		'}'
	].join('\n');

	// Plain Particle-Field cloud: each particle is a camera-facing QUAD (two triangles), not a GL point.
	// gl_PointSize / THREE.Points render unreliably (software renderers and some drivers drop point sprites
	// entirely — they came out black); billboarded quads draw on every GPU. Each vertex carries the
	// particle's `center` plus a `corner` (-0.5..0.5); the quad is offset in VIEW space so it always faces
	// the camera, and the fragment shader draws a soft round dot.
	var QUADCLOUD_VS = [
		'attribute vec2 corner;',             // `position` is the particle centre (built-in attribute)
		'uniform float uSize;',
		'varying vec2 vC;',
		'void main(){',
		'  vC = corner;',
		'  vec4 mv = modelViewMatrix * vec4(position, 1.0);',
		'  mv.xy += corner * uSize;',          // billboard: offset in camera space
		'  gl_Position = projectionMatrix * mv;',
		'}'
	].join('\n');
	// Particles that change shape (13k): each particle knows its place in up to three shapes (position, aB, aC)
	// and a seed (a random direction + a delay). uMorph runs 0..(shapes-1) with the scroll: change k is under way
	// while uMorph is between k and k+1. Particles set off a little apart (the delay) and fly out along their
	// direction half-way (uScatter), so a ball bursts before it settles into a galaxy.
	var QUADMORPH_VS = [
		'attribute vec2 corner;',
		'attribute vec3 aB;',
		'attribute vec3 aC;',
		'attribute vec4 aSeed;',
		'uniform float uSize;',
		'uniform float uMorph;',
		'uniform float uScatter;',
		'varying vec2 vC;',
		'float stage(float k){',
		'  float t = clamp(uMorph - k, 0.0, 1.0);',
		'  float d = aSeed.w * 0.35;',
		'  t = clamp((t - d) / 0.65, 0.0, 1.0);',
		'  return t * t * (3.0 - 2.0 * t);',
		'}',
		'void main(){',
		'  vC = corner;',
		'  float a = stage(0.0), b = stage(1.0);',
		'  vec3 p = mix(mix(position, aB, a), aC, b);',
		'  p += aSeed.xyz * uScatter * (sin(3.14159265 * a) + sin(3.14159265 * b));',
		'  vec4 mv = modelViewMatrix * vec4(p, 1.0);',
		'  mv.xy += corner * uSize;',
		'  gl_Position = projectionMatrix * mv;',
		'}'
	].join('\n');
	var QUADCLOUD_FS = [
		'precision highp float;',
		'uniform vec3 uColor;',
		'varying vec2 vC;',
		'void main(){',
		// edge0 MUST be < edge1 (smoothstep is undefined otherwise — that returned 0 everywhere and the
		// whole cloud discarded). 1.0 - smoothstep gives the round soft dot: opaque centre, fading edge.
		'  float a = 1.0 - smoothstep(0.15, 0.5, length(vC));',
		'  if (a < 0.02) discard;',
		'  gl_FragColor = vec4(uColor, a * 0.5);',   // softer: overlapping additive points build up gradually',
		'}'
	].join('\n');

	// Sample the image into a cols×rows grid of points; fill the geometry's position/colour/seed.
	function sampleImageInto(geo, img, cols) {
		var iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height;
		var aspect = (iw && ih) ? iw / ih : 1;
		var rows = Math.max(6, Math.round(cols / aspect));
		var cv = document.createElement('canvas'); cv.width = cols; cv.height = rows;
		var ctx = cv.getContext('2d');
		if (!ctx) { return false; }
		var data;
		try { ctx.drawImage(img, 0, 0, cols, rows); data = ctx.getImageData(0, 0, cols, rows).data; }
		catch (e) { return false; } // cross-origin taint
		var n = cols * rows, k = 0, w = 2 * aspect, h = 2;
		var pos = new Float32Array(n * 3), col = new Float32Array(n * 3), seed = new Float32Array(n);
		for (var y = 0; y < rows; y++) {
			for (var x = 0; x < cols; x++) {
				var idx = (y * cols + x) * 4, al = data[idx + 3] / 255;
				pos[k * 3]     = (cols > 1 ? (x / (cols - 1) - 0.5) : 0) * w;
				pos[k * 3 + 1] = -(rows > 1 ? (y / (rows - 1) - 0.5) : 0) * h;
				pos[k * 3 + 2] = 0;
				col[k * 3]     = (data[idx] / 255) * al;      // transparent pixels fade to black (invisible)
				col[k * 3 + 1] = (data[idx + 1] / 255) * al;
				col[k * 3 + 2] = (data[idx + 2] / 255) * al;
				seed[k] = Math.random();
				k++;
			}
		}
		geo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
		geo.setAttribute('aColor', new THREE.BufferAttribute(col, 3));
		geo.setAttribute('aSeed', new THREE.BufferAttribute(seed, 1));
		geo.computeBoundingSphere();
		return true;
	}

	function buildImageParticles(cfg) {
		var o = cfg.presetOpts || {};
		var cols = Math.max(20, Math.min(240, Math.round(o.grid_density || 120)));
		var geo = new THREE.BufferGeometry();
		var num = function (v, d) { var f = parseFloat(v); return isNaN(f) ? d : f; };
		var uniforms = {
			uTime:   { value: 0 }, uMouse: { value: new THREE.Vector2(-999, -999) },
			uSize:   { value: num(o.point_size, 6) }, uRepel: { value: num(o.repel, 0.5) },
			uRadius: { value: num(o.radius, 0.35) }, uJitter: { value: num(o.jitter, 0.015) },
			uDrift:  { value: num(o.drift, 0.4) }, uDpr: { value: Math.min(window.devicePixelRatio || 1, 2) }
		};
		if (REDUCE) { uniforms.uJitter.value = 0; uniforms.uDrift.value = 0; } // no idle drift under reduce-motion
		var mat = new THREE.ShaderMaterial({
			uniforms: uniforms, transparent: true, depthWrite: false,
			vertexShader: PARTICLE_VS, fragmentShader: PARTICLE_FS
		});
		var points = new THREE.Points(geo, mat);
		points.visible = false;
		if (o.imageUrl) {
			var img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function () { if (sampleImageInto(geo, img, cols)) { points.visible = true; } };
			img.src = o.imageUrl;
		}
		return { object: points, uniforms: uniforms, geometry: geo, material: mat };
	}

	// ---- Scroll-camera 3D scenes (Phase 2) --------------------------------------------------------
	// Each builds a THREE.Group of unlit image planes and returns a `scene3d` descriptor the generic
	// scene path (initOne + renderFrame) drives: fog bounds, an initCamera(cam) and a per-frame
	// frame(cam, prog, t, px, py) that moves the camera along its path from the scroll progress.
	var SCENE_PRESETS = ['image_tunnel', 'gallery_dolly', 'product_orbit'];
	function isScenePreset(p) { return SCENE_PRESETS.indexOf(p) >= 0; }

	function scenePlaneMat() {
		return new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, side: THREE.DoubleSide, toneMapped: false, depthWrite: false });
	}
	// Load a texture into a plane and size the plane to the image's aspect (keeping `size` as the larger edge).
	function loadPlaneTex(loader, mesh, url, size, texes) {
		loader.load(url, function (tex) {
			if (THREE.sRGBEncoding) { tex.encoding = THREE.sRGBEncoding; }
			var ar = (tex.image && tex.image.width) ? (tex.image.width / tex.image.height) : 1;
			if (ar >= 1) { mesh.scale.set(size * ar, size, 1); } else { mesh.scale.set(size, size / ar, 1); }
			mesh.material.map = tex;
			mesh.material.needsUpdate = true;
			texes.push(tex);
		});
	}
	function sceneCleanup(geo, mats, texes) {
		return function () {
			geo.dispose();
			mats.forEach(function (m) { m.dispose(); });
			texes.forEach(function (t) { if (t && t.dispose) { t.dispose(); } });
		};
	}

	// Image Tunnel: image planes line a receding tunnel; the camera dollies forward through them.
	function buildImageTunnel(cfg) {
		var o = cfg.presetOpts || {};
		var num = function (v, d) { var f = parseFloat(v); return isNaN(f) ? d : f; };
		var urls = (o.imageUrls || []).filter(Boolean);
		var count = Math.max(4, Math.min(40, Math.round(num(o.density, 14))));
		var spacing = num(o.spacing, 3.2), spread = num(o.spread, 1.7), planeSize = num(o.plane_size, 1.5);
		var arrange = o.arrangement || 'corridor', GOLDEN = 2.399963229728653;
		var group = new THREE.Group(), geo = new THREE.PlaneGeometry(1, 1), loader = new THREE.TextureLoader();
		var mats = [], texes = [], planes = [];

		for (var i = 0; i < count; i++) {
			var mat = scenePlaneMat(); mats.push(mat);
			var mesh = new THREE.Mesh(geo, mat);
			var x = 0, y = 0, ry = 0;
			if (arrange === 'corridor') { var side = (i % 2 === 0) ? -1 : 1; x = side * spread; y = ((i % 4) < 2 ? 1 : -1) * spread * 0.35; ry = -side * 0.5; }
			else if (arrange === 'spiral') { var a = i * GOLDEN; x = Math.cos(a) * spread; y = Math.sin(a) * spread; }
			else { x = Math.sin(i * 1.7) * spread * 0.25; y = Math.cos(i * 2.3) * spread * 0.25; }
			mesh.position.set(x, y, -i * spacing); mesh.rotation.y = ry; mesh.scale.set(planeSize, planeSize, 1);
			group.add(mesh); planes.push(mesh);
		}
		if (urls.length) { planes.forEach(function (mesh, i) { loadPlaneTex(loader, mesh, urls[i % urls.length], planeSize, texes); }); }

		var startZ = spacing, travel = count * spacing + 4, fog = num(o.fog, 0.6);
		return {
			object: group,
			scene3d: {
				fog: fog > 0 ? { near: spacing, far: Math.max(spacing + 2, spacing + travel * (1.25 - fog)) } : null,
				initCamera: function (cam) { cam.fov = 65; cam.updateProjectionMatrix(); cam.position.set(0, 0, startZ); },
				frame: function (cam, prog, t, px, py) {
					cam.position.z = startZ - prog * travel;
					cam.position.x += ((px * 0.5) - cam.position.x) * 0.05;
					cam.position.y += ((-py * 0.4) - cam.position.y) * 0.05;
					cam.lookAt(cam.position.x * 0.4, cam.position.y * 0.4, cam.position.z - 2);
				}
			},
			cleanup: sceneCleanup(geo, mats, texes)
		};
	}

	// Gallery Dolly: images hung on a (gently curved) wall; the camera glides sideways past them.
	function buildGalleryDolly(cfg) {
		var o = cfg.presetOpts || {};
		var num = function (v, d) { var f = parseFloat(v); return isNaN(f) ? d : f; };
		var urls = (o.imageUrls || []).filter(Boolean);
		var count = Math.max(3, Math.min(30, Math.round(num(o.count, 8))));
		var spacing = num(o.spacing, 2.6), planeSize = num(o.plane_size, 1.6);
		var curve = num(o.curve, 0.35), depth = num(o.depth, 3);
		var rows = num(o.rows, 1) >= 2 ? 2 : 1, perRow = Math.ceil(count / rows);
		var group = new THREE.Group(), geo = new THREE.PlaneGeometry(1, 1), loader = new THREE.TextureLoader();
		var mats = [], texes = [], planes = [];

		for (var i = 0; i < count; i++) {
			var mat = scenePlaneMat(); mats.push(mat);
			var mesh = new THREE.Mesh(geo, mat);
			var r = Math.floor(i / perRow), c = i % perRow;
			var x = (c - (perRow - 1) / 2) * spacing;
			var y = rows > 1 ? ((r === 0 ? 1 : -1) * planeSize * 0.62) : 0;
			mesh.position.set(x, y, -depth - Math.abs(x) * curve); // concave arc hugging the camera path
			mesh.rotation.y = -x * curve * 0.22;                   // angle outer images toward the walk
			mesh.scale.set(planeSize, planeSize, 1);
			group.add(mesh); planes.push(mesh);
		}
		if (urls.length) { planes.forEach(function (mesh, i) { loadPlaneTex(loader, mesh, urls[i % urls.length], planeSize, texes); }); }

		var halfW = ((perRow - 1) / 2) * spacing, viewDist = depth + num(o.view_dist, 3.2), fog = num(o.fog, 0.35);
		return {
			object: group,
			scene3d: {
				fog: fog > 0 ? { near: viewDist * 0.5, far: viewDist + halfW * 2 + 8 } : null,
				initCamera: function (cam) { cam.fov = 55; cam.updateProjectionMatrix(); cam.position.set(-halfW, 0, viewDist); },
				frame: function (cam, prog, t, px, py) {
					var x = -halfW + prog * (halfW * 2);
					cam.position.x += (x - cam.position.x) * 0.2;
					cam.position.y += ((-py * 0.3) - cam.position.y) * 0.05;
					cam.position.z = viewDist + px * 0.3;
					cam.lookAt(cam.position.x + (prog - 0.5) * 1.5, py * 0.2, -depth); // pan in the travel direction
				}
			},
			cleanup: sceneCleanup(geo, mats, texes)
		};
	}

	// The glTF loader bundle (GLTFLoader + DRACOLoader + RoomEnvironment built against this THREE), fetched once,
	// only when a Product Orbit has a 3D model.
	var gltfLoading = null;
	function loadGltfLoader(src) {
		if (THREE.GLTFLoader) { return Promise.resolve(); }
		if (!gltfLoading) {
			gltfLoading = new Promise(function (res, rej) {
				var sc = document.createElement('script');
				sc.src = src; sc.async = true;
				sc.onload = function () { if (THREE.GLTFLoader) { res(); } else { rej(new Error('gltf loader')); } };
				sc.onerror = rej;
				document.head.appendChild(sc);
			});
		}
		return gltfLoading;
	}

	// Product Orbit: the images face outward on a ring (a turntable); the camera orbits the centre. With a 3D model,
	// the model sits in the middle, lit like a studio product shot, and the images (if any) ring around it.
	function buildProductOrbit(cfg) {
		var o = cfg.presetOpts || {};
		var num = function (v, d) { var f = parseFloat(v); return isNaN(f) ? d : f; };
		var urls = (o.imageUrls || []).filter(Boolean);
		var hasModel = !!(o.modelUrl && o.gltfLoader);
		var radius = num(o.radius, 1.4), planeSize = num(o.plane_size, 1.8);
		var sweep = num(o.sweep, 300) * Math.PI / 180, tilt = num(o.tilt, 0.15);
		// At least 3 faces so orbiting reveals real depth; none at all when a model stands alone.
		var N = hasModel ? urls.length : Math.max(3, urls.length || 3);
		var group = new THREE.Group(), geo = new THREE.PlaneGeometry(1, 1), loader = new THREE.TextureLoader();
		var mats = [], texes = [], planes = [];
		var ready = { fn: null }, notify = function () { if (ready.fn) { ready.fn(); } };

		for (var i = 0; i < N; i++) {
			var mat = scenePlaneMat(); mats.push(mat);
			var mesh = new THREE.Mesh(geo, mat);
			var a = (i / N) * Math.PI * 2;
			mesh.position.set(Math.sin(a) * radius, 0, Math.cos(a) * radius);
			mesh.rotation.y = a; // face radially outward
			mesh.scale.set(planeSize, planeSize, 1);
			group.add(mesh); planes.push(mesh);
		}
		if (urls.length && N) { planes.forEach(function (mesh, i) { loadPlaneTex(loader, mesh, urls[i % urls.length], planeSize, texes); }); }

		// The model: centred on the origin, scaled so its longest side is `model_size`, on a pivot that can spin.
		var pivot = null, model = null, envTex = null, spin = num(o.model_spin, 0);
		if (hasModel) {
			pivot = new THREE.Group();
			group.add(pivot);
			group.add(new THREE.HemisphereLight(0xffffff, 0x404040, 0.6));
			var key = new THREE.DirectionalLight(0xffffff, 1.6); key.position.set(3, 4, 3); group.add(key);
			var rim = new THREE.DirectionalLight(new THREE.Color(cfg.colorB || '#b388ff'), 0.8); rim.position.set(-3, 1, -3); group.add(rim);
			var size = num(o.model_size, 1.8);
			loadGltfLoader(o.gltfLoader).then(function () {
				var gl = new THREE.GLTFLoader();
				if (o.draco && THREE.DRACOLoader) { var d = new THREE.DRACOLoader(); d.setDecoderPath(o.draco); gl.setDRACOLoader(d); }
				gl.load(o.modelUrl, function (gltf) {
					model = gltf.scene;
					var box = new THREE.Box3().setFromObject(model), dim = new THREE.Vector3(), c = new THREE.Vector3();
					box.getSize(dim); box.getCenter(c);
					var k = size / Math.max(dim.x, dim.y, dim.z, 1e-6);
					model.position.set(-c.x * k, -c.y * k, -c.z * k);
					model.scale.setScalar(k);
					pivot.add(model);
					notify();
				}, undefined, function (e) { if (window.console) { console.warn('WebGL Object: the 3D model could not be loaded', o.modelUrl, e); } });
			}).catch(function () {});
		}

		var orbitR = radius + num(o.distance, 3.8), camY = tilt * orbitR, fog = num(o.fog, 0.3);
		return {
			object: group,
			ready: ready,
			// Called by initOne with the renderer and scene: a studio environment so metal and glass in the model
			// reflect something (the image planes are unlit and ignore it).
			attach: hasModel ? function (renderer, scene) {
				if (!THREE.PMREMGenerator) { return; }
				loadGltfLoader(o.gltfLoader).then(function () {
					if (!THREE.RoomEnvironment) { return; }
					var pm = new THREE.PMREMGenerator(renderer);
					envTex = pm.fromScene(new THREE.RoomEnvironment(), 0.04).texture;
					pm.dispose();
					scene.environment = envTex;
					notify();
				}).catch(function () {});
			} : null,
			scene3d: {
				fog: fog > 0 ? { near: orbitR * 0.5, far: orbitR + radius + 6 } : null,
				initCamera: function (cam) { cam.fov = 50; cam.updateProjectionMatrix(); cam.position.set(0, camY, orbitR); },
				frame: function (cam, prog, t, px, py) {
					var th = prog * sweep + px * 0.3;
					// A tall canvas (a phone) sees less across than up: widen the view so the scene fits the width too
					// (moving the camera back would push it into the depth fog).
					var fov = cam.aspect && cam.aspect < 0.9 ? Math.min(100, 2 * Math.atan(Math.tan(25 * Math.PI / 180) * 0.9 / cam.aspect) * 180 / Math.PI) : 50;
					if (Math.abs(cam.fov - fov) > 0.01) { cam.fov = fov; cam.updateProjectionMatrix(); }
					cam.position.set(Math.sin(th) * orbitR, camY + (-py * 0.5), Math.cos(th) * orbitR);
					cam.lookAt(0, 0, 0);
					if (pivot && spin && !REDUCE) { pivot.rotation.y = t * spin * 0.5; }
				}
			},
			cleanup: function () {
				sceneCleanup(geo, mats, texes)();
				if (envTex) { envTex.dispose(); }
				if (model) {
					model.traverse(function (n) {
						if (n.geometry) { n.geometry.dispose(); }
						if (n.material) {
							(Array.isArray(n.material) ? n.material : [n.material]).forEach(function (m) {
								for (var k in m) { if (m[k] && m[k].isTexture) { m[k].dispose(); } }
								m.dispose();
							});
						}
					});
				}
			}
		};
	}

	// Map each preset's named sub-options onto the generic uP1..uP3 slots.
	function paramFor(cfg, n) {
		var o = cfg.presetOpts || {};
		var num = function (v, d) { return (v === undefined || v === null || v === '') ? d : parseFloat(v); };
		var t;
		switch (cfg.preset) {
			case 'gradient_mesh': t = [num(o.blend_speed, 0.4), num(o.grain, 0.15), 0]; break;
			case 'plasma':        t = [num(o.scale, 3), num(o.flow_speed, 0.5), num(o.contrast, 0.6)]; break;
			case 'aurora':        t = [num(o.band_count, 3), num(o.drift_speed, 0.4), num(o.softness, 0.5)]; break;
			case 'fluid':         t = [num(o.viscosity, 0.5), num(o.splat_strength, 0.6), 0]; break;
			case 'dots':          t = [num(o.grid_density, 40), num(o.dot_size, 0.5), (o.dot_style === 'halftone' ? 1 : 0)]; break;
			case 'image_distort': t = [num(o.strength, 0.3), 0, 0]; break;
			case 'image_transition': t = [num(o.strength, 0.6), ({ fade: 0, ripple: 1, liquid: 2, displace: 3, wave: 4 })[o.transition] || 0, 0]; break;
			case 'pixel_glow':    t = [num(o.cell_size, 22), num(o.glow, 0.6), num(o.speed, 0.4)]; break;
			case 'black_hole':    t = [num(o.hole_size, 0.16), num(o.spin_speed, 0.4), num(o.disc_glow, 0.7)]; break;
			case 'clouds':        t = [num(o.coverage, 0.5), num(o.drift_speed, 0.3), num(o.softness, 0.5)]; break;
			case 'image_fluid':   t = [num(o.strength, 0.5), 0, 0]; break;
			case 'image_smear':   t = [num(o.strength, 0.6), 0, 0]; break;
			case 'image_ripple':  t = [num(o.strength, 0.6), num(o.ring_size, 0.5), num(o.speed, 0.5)]; break;
			case 'image_halftone': t = [num(o.dot_size, 10), (o.ink === 'ink' ? 1 : 0), num(o.motion, 0.3)]; break;
			default:              t = [0, 0, 0];
		}
		return t[n - 1];
	}

	function buildShader(cfg) {
		var uniforms = {
			uTime:       { value: 0 },
			uResolution: { value: new THREE.Vector2(1, 1) },
			uMouse:      { value: new THREE.Vector2(0, 0) },
			uScroll:     { value: 0 },
			uColorA:     { value: new THREE.Color(cfg.colorA || '#6aa6ff') },
			uColorB:     { value: new THREE.Color(cfg.colorB || '#b388ff') },
			uP1:         { value: paramFor(cfg, 1) },
			uP2:         { value: paramFor(cfg, 2) },
			uP3:         { value: paramFor(cfg, 3) },
			uTexture:    { value: null },
			uHasTex:     { value: 0 },
			uTexB:       { value: null },
			uProgress:   { value: 0 },
			uPoint:      { value: new THREE.Vector2(0.5, 0.5) },
			uPointerOn:  { value: 0 },
			uTexAspect:  { value: 1.5 }
		};
		if (cfg.preset === 'image_ripple') {
			var drops = [];
			for (var di = 0; di < DROPS; di++) { drops.push(new THREE.Vector4(0, 0, -99, 0)); }
			uniforms.uDrops = { value: drops };
		}
		if (cfg.preset === 'image_fluid' || cfg.preset === 'image_smear') { uniforms.uField = { value: null }; }
		if (cfg.preset === 'image_halftone') { var lv = parseFloat((cfg.presetOpts || {}).lens); uniforms.uLens = { value: isNaN(lv) ? 140 : lv }; }
		var mat = new THREE.ShaderMaterial({
			vertexShader: QUAD_VS,
			fragmentShader: FRAG_HEAD + '\n' + FRAG[cfg.preset],
			uniforms: uniforms
		});
		var geo = new THREE.PlaneGeometry(2, 2);
		var tex = null;
		if (cfg.preset === 'image_distort' && cfg.presetOpts && cfg.presetOpts.imageUrl) {
			tex = new THREE.TextureLoader().load(cfg.presetOpts.imageUrl, function () { uniforms.uHasTex.value = 1; });
			uniforms.uTexture.value = tex;
			// hover_only starts un-distorted and eases up on pointer-over.
			if (cfg.presetOpts.hover_only === 'yes') { uniforms.uP1.value = 0; }
		}
		var txState = null;
		if (cfg.preset === 'image_transition' && cfg.presetOpts) {
			var urls = cfg.presetOpts.imageUrls || [];
			var loader = new THREE.TextureLoader();
			var list = urls.map(function (u) { var tx = loader.load(u); tx.minFilter = THREE.LinearFilter; tx.generateMipmaps = false; return tx; });
			if (list.length) {
				uniforms.uTexture.value = list[0];
				uniforms.uTexB.value = list[list.length > 1 ? 1 : 0];
				uniforms.uHasTex.value = 1;
			}
			txState = {
				list: list, i: 0, t0: null, phase: 'hold',
				interval: Math.max(0.5, parseFloat(cfg.presetOpts.interval) || 3.5),
				duration: Math.max(0.1, parseFloat(cfg.presetOpts.duration) || 1.2)
			};
		}
		// Image effects: the picture, or a muted looping video in its place. `ready.fn` (set by initOne) redraws
		// once the first picture arrives, so a paused element (reduced motion, off screen) is never left blank.
		var ready = { fn: null }, video = null, still = null;
		if (isImageFx(cfg.preset)) {
			var mo = cfg.presetOpts || {};
			var notify = function () { if (ready.fn) { ready.fn(); } };
			if (mo.videoUrl) {
				video = document.createElement('video');
				video.muted = true; video.loop = true; video.playsInline = true; video.preload = 'auto';
				video.setAttribute('muted', ''); video.setAttribute('playsinline', ''); video.crossOrigin = 'anonymous';
				video.src = mo.videoUrl;
				tex = new THREE.VideoTexture(video);
				tex.minFilter = THREE.LinearFilter; tex.generateMipmaps = false;
				video.addEventListener('loadeddata', function () {
					if (video.videoWidth) { uniforms.uTexAspect.value = video.videoWidth / video.videoHeight; }
					uniforms.uTexture.value = tex; uniforms.uHasTex.value = 1; tex.needsUpdate = true; notify();
				});
			}
			if (mo.imageUrl) {
				still = new THREE.TextureLoader().load(mo.imageUrl, function (t2) {
					if (video && uniforms.uTexture.value === tex) { return; } // the video got there first
					if (t2.image && t2.image.width) { uniforms.uTexAspect.value = t2.image.width / t2.image.height; }
					uniforms.uTexture.value = t2; uniforms.uHasTex.value = 1; notify();
				});
				still.minFilter = THREE.LinearFilter; still.generateMipmaps = false;
				if (!video) { tex = still; still = null; }
			}
		}
		var fluid = (cfg.preset === 'image_fluid' || cfg.preset === 'image_smear') ? makeFluid(cfg, uniforms) : null;
		return { object: new THREE.Mesh(geo, mat), uniforms: uniforms, geometry: geo, material: mat, texture: tex, still: still, shader: true, txState: txState, ready: ready, video: video, fluid: fluid };
	}

	// Fluid image: a small velocity field (two render targets, ping-pong). Each frame it carries itself along, drains
	// back to rest, and takes a push from the pointer's movement. 8-bit targets work on every device: velocity is stored
	// as v * 0.25 + 0.5, and a fixed drain (not only a multiply) makes sure small values reach exactly zero.
	function makeFluid(cfg, displayUniforms) {
		var o = cfg.presetOpts || {};
		var smear = cfg.preset === 'image_smear';
		// Smear: Width is the brush, and Settle is the opposite of Linger (higher = back to rest sooner).
		var brush = parseFloat(smear ? o.width : o.brush); if (!isFinite(brush)) { brush = 0.5; }
		var linger = smear ? 1 - parseFloat(o.settle) : parseFloat(o.linger); if (!isFinite(linger)) { linger = 0.5; }
		var W = 128, H = 128;
		var opts = { minFilter: THREE.LinearFilter, magFilter: THREE.LinearFilter, format: THREE.RGBAFormat, type: THREE.UnsignedByteType, depthBuffer: false, stencilBuffer: false };
		var rtA = new THREE.WebGLRenderTarget(W, H, opts), rtB = new THREE.WebGLRenderTarget(W, H, opts);
		var u = {
			uPrev:   { value: null },
			uPoint:  { value: new THREE.Vector2(0.5, 0.5) },
			uForce:  { value: new THREE.Vector2(0, 0) },
			uRadius: { value: 0.002 + brush * 0.012 },
			uDecay:  { value: 0.93 + linger * 0.06 },
			uAspect: { value: 1 },
			uTexel:  { value: new THREE.Vector2(1 / W, 1 / H) },
			uAdv:    { value: smear ? 0.6 : 3.0 }
		};
		var mat = new THREE.ShaderMaterial({
			vertexShader: QUAD_VS,
			fragmentShader: [
				'precision highp float; varying vec2 vUv;',
				'uniform sampler2D uPrev; uniform vec2 uPoint; uniform vec2 uForce; uniform float uRadius;',
				'uniform float uDecay; uniform float uAspect; uniform vec2 uTexel; uniform float uAdv;',
				'vec2 rd(vec2 uv){return (texture2D(uPrev,uv).xy-0.5)*4.0;}',
				'void main(){vec2 v0=rd(vUv);vec2 back=vUv-v0*uTexel*uAdv;',
				'vec2 v=rd(back)*0.6+(rd(back+vec2(uTexel.x,0.0))+rd(back-vec2(uTexel.x,0.0))+rd(back+vec2(0.0,uTexel.y))+rd(back-vec2(0.0,uTexel.y)))*0.1;',
				'v*=uDecay;float l=length(v);v=l>0.012?v*(l-0.012)/l:vec2(0.0);',
				'vec2 d=(vUv-uPoint)*vec2(uAspect,1.0);v+=uForce*exp(-dot(d,d)/uRadius);',
				'l=length(v);if(l>1.9){v*=1.9/l;}',
				'gl_FragColor=vec4(v*0.25+0.5,0.5,1.0);}'
			].join('\n'),
			uniforms: u,
			depthTest: false, depthWrite: false
		});
		var geo = new THREE.PlaneGeometry(2, 2);
		var scene = new THREE.Scene(); scene.add(new THREE.Mesh(geo, mat));
		var cam = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
		var cleared = false;
		return {
			// x, y: the brush position (uv); fx, fy: its movement this frame (uv).
			step: function (renderer, x, y, fx, fy, aspect) {
				if (!cleared) {
					var prevColor = renderer.getClearColor(new THREE.Color()), prevAlpha = renderer.getClearAlpha();
					renderer.setClearColor(new THREE.Color(0.5, 0.5, 0.5), 1);
					renderer.setRenderTarget(rtA); renderer.clear(); renderer.setRenderTarget(rtB); renderer.clear();
					renderer.setRenderTarget(null); renderer.setClearColor(prevColor, prevAlpha);
					cleared = true;
				}
				u.uPrev.value = rtA.texture;
				u.uPoint.value.set(x, y);
				u.uForce.value.set(Math.max(-1.6, Math.min(1.6, fx * 60)), Math.max(-1.6, Math.min(1.6, fy * 60)));
				u.uAspect.value = aspect;
				renderer.setRenderTarget(rtB); renderer.render(scene, cam); renderer.setRenderTarget(null);
				var tmp = rtA; rtA = rtB; rtB = tmp;
				displayUniforms.uField.value = rtA.texture;
			},
			dispose: function () { rtA.dispose(); rtB.dispose(); mat.dispose(); geo.dispose(); }
		};
	}

	// Checked once per page, and the test context is released at once: a context per element (never freed) used up
	// the browser's limit of about 16 and made it drop the oldest live one on pages with many WebGL elements.
	var WEBGL_OK = null;
	function hasWebGL() {
		if (WEBGL_OK !== null) { return WEBGL_OK; }
		try {
			var c = document.createElement('canvas');
			var gl = window.WebGLRenderingContext && (c.getContext('webgl') || c.getContext('experimental-webgl'));
			WEBGL_OK = !!gl;
			var lose = gl && gl.getExtension && gl.getExtension('WEBGL_lose_context');
			if (lose) { lose.loseContext(); }
		} catch (e) { WEBGL_OK = false; }
		return WEBGL_OK;
	}

	function fallback(root) { root.classList.add('fw-webgl--fallback'); }

	function detailFor(quality) {
		if (quality === 'high') { return 6; }
		if (quality === 'low') { return 3; }
		return 4; // auto
	}

	// Auto quality downgrade hint for weak / mobile GPUs.
	function isWeak() {
		var mem = navigator.deviceMemory || 4;
		var cores = navigator.hardwareConcurrency || 4;
		var mobile = /Mobi|Android|iPhone|iPad/i.test(navigator.userAgent || '');
		return mobile || mem <= 2 || cores <= 2;
	}

	function makeEnv(renderer, a, b) {
		var size = 256;
		var c = document.createElement('canvas'); c.width = size; c.height = size;
		var ctx = c.getContext('2d');
		var g = ctx.createLinearGradient(0, 0, 0, size);
		g.addColorStop(0, b); g.addColorStop(0.5, a); g.addColorStop(1, '#05070d');
		ctx.fillStyle = g; ctx.fillRect(0, 0, size, size);
		var rg = ctx.createRadialGradient(size * 0.72, size * 0.28, 0, size * 0.72, size * 0.28, size * 0.55);
		rg.addColorStop(0, 'rgba(255,255,255,0.95)'); rg.addColorStop(1, 'rgba(255,255,255,0)');
		ctx.fillStyle = rg; ctx.fillRect(0, 0, size, size);
		// A second, softer highlight for richer reflections on dark backgrounds.
		var rg2 = ctx.createRadialGradient(size * 0.24, size * 0.7, 0, size * 0.24, size * 0.7, size * 0.42);
		rg2.addColorStop(0, 'rgba(255,255,255,0.55)'); rg2.addColorStop(1, 'rgba(255,255,255,0)');
		ctx.fillStyle = rg2; ctx.fillRect(0, 0, size, size);

		var tex = new THREE.CanvasTexture(c);
		tex.mapping = THREE.EquirectangularReflectionMapping;
		var pmrem = new THREE.PMREMGenerator(renderer);
		var env = pmrem.fromEquirectangular(tex).texture;
		tex.dispose(); pmrem.dispose();
		return env;
	}

	// Where each of `count` particles sits in a formation, as a flat [x,y,z,…] array (deterministic per shape).
	function formation(shape, count) {
		var pos = new Float32Array(count * 3);
		var rnd = (function () { var s = 2246; return function () { s = (s * 16807) % 2147483647; return s / 2147483647; }; })(); // deterministic
		var off = 2 / count, inc = Math.PI * (3 - Math.sqrt(5));
		for (var i = 0; i < count; i++) {
			var x3 = i * 3, X, Y, Z;
			if (shape === 'galaxy') {            // a spiral galaxy — logarithmic arms, thin disk, tilted toward the camera
				var arms = 4, t = i / count, arm = ( i % arms ) * ( 2 * Math.PI / arms );
				var ang = t * 5.5 * Math.PI + arm + ( rnd() - 0.5 ) * 0.5, rad = Math.pow( t, 0.65 );
				var gx = Math.cos( ang ) * rad, gy = Math.sin( ang ) * rad, gz = ( rnd() - 0.5 ) * 0.12 * ( 1 - rad * 0.7 );
				// Disk in XY (faces the camera on +Z), tilted ~55° around X so it reads as a 3D spiral.
				X = gx; Y = gy * 0.57 - gz * 0.82; Z = gy * 0.82 + gz * 0.57;
			} else if (shape === 'ring') {       // a torus band
				var u = rnd() * 6.2831853, v = rnd() * 6.2831853, Rr = 0.82, rr = 0.2;
				X = ( Rr + rr * Math.cos( v ) ) * Math.cos( u ); Y = rr * Math.sin( v ); Z = ( Rr + rr * Math.cos( v ) ) * Math.sin( u );
			} else if (shape === 'wave') {       // a rippling grid plane (tilted by rotation)
				var side = Math.max( 2, Math.round( Math.sqrt( count ) ) ), gx = i % side, gz = ( i / side ) | 0;
				X = ( gx / ( side - 1 ) - 0.5 ) * 2; Z = ( gz / ( side - 1 ) - 0.5 ) * 2; Y = Math.sin( X * 3.0 ) * Math.cos( Z * 3.0 ) * 0.22;
			} else if (shape === 'cube') {       // a soft-edged volumetric cloud
				X = ( rnd() - 0.5 ) * 2; Y = ( rnd() - 0.5 ) * 2; Z = ( rnd() - 0.5 ) * 2;
			} else if (shape === 'helix') {      // a double helix
				var strand = i % 2, hp = ( i >> 1 ) / Math.max( 1, count / 2 ), ha = hp * 9.0 * Math.PI + strand * Math.PI;
				X = Math.cos( ha ) * 0.5; Z = Math.sin( ha ) * 0.5; Y = ( hp - 0.5 ) * 2;
			} else {                             // sphere shell (fibonacci) — the default
				var y = i * off - 1 + off / 2, r = Math.sqrt( Math.max( 0, 1 - y * y ) ), phi = i * inc;
				X = Math.cos( phi ) * r; Y = y; Z = Math.sin( phi ) * r;
			}
			pos[ x3 ] = X; pos[ x3 + 1 ] = Y; pos[ x3 + 2 ] = Z;
		}
		return pos;
	}

	function buildMesh(cfg, env) {
		var preset = cfg.preset || 'glass';
		var opts = cfg.presetOpts || {};
		var colA = new THREE.Color(cfg.colorA || '#6aa6ff');

		if (preset === 'image_particles') { return buildImageParticles(cfg); }
		if (preset === 'image_tunnel') { return buildImageTunnel(cfg); }
		if (preset === 'gallery_dolly') { return buildGalleryDolly(cfg); }
		if (preset === 'product_orbit') { return buildProductOrbit(cfg); }

		if (preset === 'particles') {
			var count = Math.max(500, Math.min(12000, opts.particle_count || 4000));
			// Particle FORMATION — the cloud's resting shape (the 3D path then auto-rotates / parallaxes it).
			// With "Change shape on scroll" the later shapes are built too, one place per particle in each.
			var shapes = [ opts.shape || 'sphere' ];
			if (opts.morph === 'yes') {
				if (opts.morph_to) { shapes.push(opts.morph_to); }
				if (opts.morph_then && opts.morph_then !== 'none') { shapes.push(opts.morph_then); }
			}
			var sets = shapes.map(function (sh) { return formation(sh, count); });
			var pos = sets[0], i;
			// Expand each particle center into a camera-facing quad (4 verts + 2 triangles) — see QUADCLOUD_VS.
			var V = count * 4, verts = new Float32Array(V * 3), corners = new Float32Array(V * 2);
			var index = new Uint32Array(count * 6);
			var CQ = [ -0.5, -0.5, 0.5, -0.5, 0.5, 0.5, -0.5, 0.5 ];
			for (i = 0; i < count; i++) {
				var cx = pos[ i * 3 ], cy = pos[ i * 3 + 1 ], cz = pos[ i * 3 + 2 ];
				for (var k = 0; k < 4; k++) {
					var vi = i * 4 + k;
					verts[ vi * 3 ] = cx; verts[ vi * 3 + 1 ] = cy; verts[ vi * 3 + 2 ] = cz;
					corners[ vi * 2 ] = CQ[ k * 2 ]; corners[ vi * 2 + 1 ] = CQ[ k * 2 + 1 ];
				}
				var b = i * 4, ii = i * 6;
				index[ ii ] = b; index[ ii + 1 ] = b + 1; index[ ii + 2 ] = b + 2;
				index[ ii + 3 ] = b; index[ ii + 4 ] = b + 2; index[ ii + 5 ] = b + 3;
			}
			var pg = new THREE.BufferGeometry();
			pg.setAttribute('position', new THREE.BufferAttribute(verts, 3)); // centre per vertex (Three.js needs `position` for the bounding sphere)
			pg.setAttribute('corner', new THREE.BufferAttribute(corners, 2));
			var morphing = sets.length > 1;
			if (morphing) {
				// Each vertex of a quad repeats its particle's places in the later shapes and its seed.
				var vB = new Float32Array(V * 3), vC = new Float32Array(V * 3), seed = new Float32Array(V * 4);
				var sB = sets[1], sC = sets[2] || sets[1];
				var srnd = (function () { var q = 917; return function () { q = (q * 16807) % 2147483647; return q / 2147483647; }; })();
				for (i = 0; i < count; i++) {
					var u1 = srnd() * 2 - 1, th = srnd() * 6.2831853, rr = Math.sqrt(1 - u1 * u1), len = 0.4 + srnd() * 0.6, dl = srnd();
					for (var k2 = 0; k2 < 4; k2++) {
						var w = i * 4 + k2;
						vB[ w * 3 ] = sB[ i * 3 ]; vB[ w * 3 + 1 ] = sB[ i * 3 + 1 ]; vB[ w * 3 + 2 ] = sB[ i * 3 + 2 ];
						vC[ w * 3 ] = sC[ i * 3 ]; vC[ w * 3 + 1 ] = sC[ i * 3 + 1 ]; vC[ w * 3 + 2 ] = sC[ i * 3 + 2 ];
						seed[ w * 4 ] = rr * Math.cos(th) * len; seed[ w * 4 + 1 ] = u1 * len; seed[ w * 4 + 2 ] = rr * Math.sin(th) * len; seed[ w * 4 + 3 ] = dl;
					}
				}
				pg.setAttribute('aB', new THREE.BufferAttribute(vB, 3));
				pg.setAttribute('aC', new THREE.BufferAttribute(vC, 3));
				pg.setAttribute('aSeed', new THREE.BufferAttribute(seed, 4));
			}
			pg.setIndex(new THREE.BufferAttribute(index, 1));
			// Particle world radius from particle_size (0.005–0.08). The quad spans ±0.5·uSize.
			var usz = Math.max(0.015, Math.min(0.14, (opts.particle_size || 0.02) * 1.8));
			var pu = { uSize: { value: usz }, uColor: { value: new THREE.Color(colA) } };
			if (morphing) { pu.uMorph = { value: 0 }; pu.uScatter = { value: Math.max(0, Math.min(2, parseFloat(opts.morph_scatter))) || 0 }; }
			var pm = new THREE.ShaderMaterial({
				vertexShader: morphing ? QUADMORPH_VS : QUADCLOUD_VS, fragmentShader: QUADCLOUD_FS,
				uniforms: pu,
				transparent: true, depthWrite: false, blending: THREE.AdditiveBlending
			});
			var pmesh = new THREE.Mesh(pg, pm);
			pmesh.frustumCulled = false; // billboard quads extend past the centre-based bounding sphere
			var morph = null;
			if (morphing) {
				var ms = Math.max(0, Math.min(95, isNaN(parseFloat(opts.morph_start)) ? 25 : parseFloat(opts.morph_start))) / 100;
				var me = Math.max(5, Math.min(100, isNaN(parseFloat(opts.morph_end)) ? 75 : parseFloat(opts.morph_end))) / 100;
				if (me <= ms + 0.02) { me = Math.min(1, ms + 0.05); }
				morph = { u: pu.uMorph, steps: sets.length - 1, start: ms, end: me };
			}
			return { object: pmesh, uniforms: null, geometry: pg, material: pm, morph: morph };
		}

		var geo = new THREE.IcosahedronGeometry(1, detailFor(cfg.quality));
		var mat;
		if (preset === 'metal') {
			mat = new THREE.MeshPhysicalMaterial({
				color: colA, metalness: opts.metalness != null ? opts.metalness : 1,
				roughness: opts.roughness != null ? opts.roughness : 0.15,
				envMap: env, envMapIntensity: 1.2
			});
		} else if (preset === 'sphere') {
			mat = new THREE.MeshPhysicalMaterial({
				color: colA, metalness: 0,
				roughness: opts.roughness != null ? opts.roughness : 0.6,
				envMap: env, envMapIntensity: 0.6
			});
		} else { // glass
			mat = new THREE.MeshPhysicalMaterial({
				color: new THREE.Color('#ffffff'),
				metalness: 0, roughness: 0.04,
				transmission: 1, thickness: 1.2,
				ior: opts.ior != null ? opts.ior : 1.45,
				iridescence: opts.iridescence != null ? opts.iridescence : 0.3,
				iridescenceIOR: 1.3,
				clearcoat: 1, clearcoatRoughness: 0.12,
				specularIntensity: 1,
				envMap: env, envMapIntensity: 2,
				attenuationColor: colA, attenuationDistance: 1.6
			});
		}

		// Inject GPU noise displacement (+ recomputed normal) into the vertex shader.
		var uniforms = { uTime: { value: 0 }, uAmp: { value: (cfg.noiseAmount || 0) * 0.45 }, uFreq: { value: 1.1 } };
		mat.onBeforeCompile = function (shader) {
			shader.uniforms.uTime = uniforms.uTime;
			shader.uniforms.uAmp = uniforms.uAmp;
			shader.uniforms.uFreq = uniforms.uFreq;
			shader.vertexShader = 'uniform float uTime;uniform float uAmp;uniform float uFreq;\n' + SIMPLEX + '\n' + shader.vertexShader;
			shader.vertexShader = shader.vertexShader.replace(
				'#include <beginnormal_vertex>',
				[
					'#include <beginnormal_vertex>',
					'vec3 _p = position*uFreq + uTime;',
					'float _n = snoise(_p);',
					'float _e = 0.35;',
					'vec3 _grad = vec3(snoise(_p+vec3(_e,0.0,0.0))-_n, snoise(_p+vec3(0.0,_e,0.0))-_n, snoise(_p+vec3(0.0,0.0,_e))-_n);',
					'objectNormal = normalize(objectNormal - uAmp*(_grad - dot(_grad,objectNormal)*objectNormal));'
				].join('\n')
			);
			shader.vertexShader = shader.vertexShader.replace(
				'#include <begin_vertex>',
				'#include <begin_vertex>\ntransformed += normal * (_n * uAmp);'
			);
		};

		return { object: new THREE.Mesh(geo, mat), uniforms: uniforms, geometry: geo, material: mat };
	}

	// Per-page WebGL budget + deterministic teardown. Browsers hard-cap ~16 live contexts; past that the
	// oldest canvases silently go blank. We cap well under that and fall back to the poster/CSS when the
	// budget is spent, and REAP a context the moment its element leaves the DOM — even while paused /
	// off-screen. (The old code only disposed from inside the running rAF loop, so a node removed while
	// stopped leaked its renderer + GL context — common in the builder preview / any AJAX re-render.)
	var LIVE = 0, MAX_LIVE = 8, INSTANCES = [], reaper = null;
	function removeInstance(root) { for (var i = 0; i < INSTANCES.length; i++) { if (INSTANCES[i].root === root) { INSTANCES.splice(i, 1); return; } } }
	function ensureReaper() {
		if (reaper || !('MutationObserver' in window)) { return; }
		reaper = new MutationObserver(function () {
			for (var i = INSTANCES.length - 1; i >= 0; i--) { if (!document.contains(INSTANCES[i].root)) { INSTANCES[i].dispose(); } }
		});
		reaper.observe(document.documentElement, { childList: true, subtree: true });
	}

	function initOne(root) {
		if (root.__webglReady) { return; }
		root.__webglReady = true;

		var poster = root.querySelector('.fw-webgl__poster');

		// Background mode: fill the parent <section> and sit behind its content.
		// Relocate the canvas to be a direct child of the section so it positions
		// relative to the section (not its column) and the content paints on top.
		var bgMode = root.getAttribute('data-webgl-bg') === '1';
		var sectionEl = null;
		if (bgMode) {
			sectionEl = window.upwBandOf ? window.upwBandOf(root) : (root.closest('section') || root.parentElement);
			if (sectionEl) {
				sectionEl.classList.add('fw-webgl-host');
				if (root.parentElement !== sectionEl) {
					sectionEl.insertBefore(root, sectionEl.firstChild);
				}
			}
		}

		if (!THREE || !hasWebGL()) { fallback(root); return; }

		var cfg;
		try { cfg = JSON.parse(root.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }
		// Reduce-motion: prefer a poster; otherwise we still draw ONE static frame below. The image effects draw their
		// still frame instead (the picture, or the halftone dots), since their poster is just the plain picture.
		if (REDUCE && poster && !isImageFx(cfg.preset)) { fallback(root); return; }
		if (cfg.quality === 'auto' && isWeak()) { cfg.quality = 'low'; }

		var host = root.querySelector('.fw-webgl__canvas') || root;
		var transparent = (cfg.background === 'transparent');

		if (LIVE >= MAX_LIVE) { fallback(root); return; } // per-page WebGL budget spent → poster/CSS fallback
		var renderer;
		try {
			renderer = new THREE.WebGLRenderer({ alpha: transparent, antialias: cfg.quality !== 'low', powerPreference: 'high-performance' });
		} catch (e) { fallback(root); return; }
		LIVE++;

		var dprCap = cfg.dprCap || 2;
		if (cfg.quality === 'low') { dprCap = Math.min(dprCap, 1.5); }
		renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, dprCap));
		renderer.outputEncoding = THREE.sRGBEncoding;
		renderer.toneMapping = THREE.ACESFilmicToneMapping;
		renderer.toneMappingExposure = 1.2;
		if (!transparent) { renderer.setClearColor(new THREE.Color(cfg.background === 'solid' ? (cfg.bgColor || '#0b0f1a') : '#05070d'), 1); }
		host.appendChild(renderer.domElement);

		var shaderMode = isShaderPreset(cfg.preset);

		var scene = new THREE.Scene();
		var camera, env = null, built, obj, s = parseFloat(cfg.scale);
		if (!isFinite(s) || s <= 0) { s = 1; } // guard: a non-finite scale makes the object matrix NaN → nothing renders

		if (shaderMode) {
			// Full-screen quad + fragment shader: no 3D camera/lights/env needed.
			camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
			built = buildShader(cfg);
			obj = built.object;
			scene.add(obj);
		} else {
			camera = new THREE.PerspectiveCamera(45, 1, 0.1, 100);
			// Closer camera → the object fills the frame (and bleeds slightly past the
			// edges, like Hatom's hero blobs) rather than floating small in the middle.
			camera.position.set(0, 0, 2.5);

			// Particle presets are unlit (their own shader) — skip the env + lights they never use (the PMREM
			// env can also stall/fail silently on some GPUs, which would take the whole canvas black).
			if (cfg.preset !== 'image_particles' && cfg.preset !== 'particles' && !isScenePreset(cfg.preset)) {
				// Glass transmission needs an environment; metal/sphere use it for reflections.
				env = makeEnv(renderer, cfg.colorA || '#6aa6ff', cfg.colorB || '#b388ff');
				scene.environment = env;

				var key = new THREE.DirectionalLight(0xffffff, 2.0); key.position.set(2, 3, 2); scene.add(key);
				var rim = new THREE.DirectionalLight(new THREE.Color(cfg.colorB || '#b388ff'), 1.5); rim.position.set(-3, -1, -2); scene.add(rim);
				var fill = new THREE.DirectionalLight(new THREE.Color(cfg.colorA || '#6aa6ff'), 0.8); fill.position.set(0, -2, 3); scene.add(fill);
				scene.add(new THREE.AmbientLight(0xffffff, 0.3));
			}

			built = buildMesh(cfg, env);
			obj = built.object;
			obj.scale.setScalar(s);
			scene.add(obj);

			// Scroll-camera 3D scenes (tunnel / gallery dolly / product orbit): seat the camera on its path
			// and add depth fog so far planes melt into the background. The camera move is in renderFrame.
			if (built.attach) { built.attach(renderer, scene); }
			if (built.scene3d) {
				if (built.scene3d.initCamera) { built.scene3d.initCamera(camera); }
				if (built.scene3d.fog) {
					var fogCol = new THREE.Color(cfg.background === 'solid' ? (cfg.bgColor || '#05070d') : '#05070d');
					scene.fog = new THREE.Fog(fogCol, built.scene3d.fog.near, built.scene3d.fog.far);
				}
			}
		}

		var size = function () {
			var w = root.clientWidth || 1, h = root.clientHeight || 1;
			renderer.setSize(w, h, false);
			if (shaderMode) {
				built.uniforms.uResolution.value.set(w, h);
			} else {
				camera.aspect = w / h; camera.updateProjectionMatrix();
			}
		};
		size();

		// Pointer + parallax. In background mode the canvas is click-through, so
		// listen on the window and measure against the section instead of the root.
		var px = 0, py = 0, tx = 0, ty = 0;
		if (cfg.pointerFollow || cfg.preset === 'image_particles') {
			var moveTarget = bgMode ? window : root;
			var rectSource = (bgMode && sectionEl) ? sectionEl : root;
			moveTarget.addEventListener('pointermove', function (e) {
				var r = rectSource.getBoundingClientRect();
				tx = ((e.clientX - r.left) / r.width - 0.5) * 2;
				ty = ((e.clientY - r.top) / r.height - 0.5) * 2;
			});
			if (!bgMode) {
				root.addEventListener('pointerleave', function () { tx = 0; ty = 0; });
			}
		}

		// Image Distortion "hover only": ramp the distortion up while the pointer is over.
		var hoverActive = 0;
		if (shaderMode && cfg.preset === 'image_distort' && cfg.presetOpts && cfg.presetOpts.hover_only === 'yes') {
			var hoverTarget = (bgMode && sectionEl) ? sectionEl : root;
			hoverTarget.addEventListener('pointerenter', function () { hoverActive = 1; });
			hoverTarget.addEventListener('pointerleave', function () { hoverActive = 0; });
		}

		var clock = new THREE.Clock();
		var running = false, last = 0;

		// Shader presets: the pointer in uv (y up) for uPoint / uPointerOn, a pointer press for Ripple's rings.
		var pt = { x: 0.5, y: 0.5, last: -99 };
		var rp = { i: 0, lx: -1, ly: -1, lt: 0, next: 0 };
		var fl = { px: 0.5, py: 0.5, first: true };
		var fxOpts = cfg.presetOpts || {};
		function addDrop(x, y, a) {
			if (!built.uniforms || !built.uniforms.uDrops) { return; }
			built.uniforms.uDrops.value[rp.i].set(x, y, clock.getElapsedTime(), a);
			rp.i = (rp.i + 1) % DROPS;
		}
		var ptTarget = null, onPt = null, onPtLeave = null;
		if (shaderMode) {
			ptTarget = bgMode ? window : root;
			var ptRect = (bgMode && sectionEl) ? sectionEl : root;
			onPt = function (e) {
				var r = ptRect.getBoundingClientRect();
				var x = (e.clientX - r.left) / (r.width || 1), y = 1 - (e.clientY - r.top) / (r.height || 1);
				if (x < 0 || x > 1 || y < 0 || y > 1) { pt.last = -99; return; }
				pt.x = x; pt.y = y; pt.last = clock.getElapsedTime();
				if (e.type === 'pointerdown') { addDrop(x, y, 1.2); }
			};
			// Image effects in a box: a sideways finger drag works the effect, an up-down one still scrolls the page.
			if (!bgMode && isImageFx(cfg.preset) && !REDUCE) { root.style.touchAction = 'pan-y'; }
			ptTarget.addEventListener('pointermove', onPt, { passive: true });
			ptTarget.addEventListener('pointerdown', onPt, { passive: true });
			if (!bgMode) { onPtLeave = function () { pt.last = -99; }; root.addEventListener('pointerleave', onPtLeave); }
		}
		var minDelta = (cfg.quality === 'low') ? (1 / 30) : 0;

		function renderFrame() {
			var t = clock.getElapsedTime();

			// Smooth the pointer toward its target.
			px += (tx - px) * 0.06; py += (ty - py) * 0.06;

			// ---- Shader path: feed the quad's uniforms and draw. ----
			if (shaderMode) {
				var u = built.uniforms;
				u.uTime.value = t;
				u.uMouse.value.set(px, py);
				var idle = (t - pt.last) > 2.5;
				u.uPointerOn.value += ((idle ? 0 : 1) - u.uPointerOn.value) * 0.08;
				u.uPoint.value.x += (pt.x - u.uPoint.value.x) * 0.3;
				u.uPoint.value.y += (pt.y - u.uPoint.value.y) * 0.3;
				// Fluid image: move the brush (the pointer, or a slow figure-of-eight when idle) and step the field.
				if (built.fluid) {
					var bx = u.uPoint.value.x, by = u.uPoint.value.y, stir = (cfg.preset === 'image_smear') ? fxOpts.auto === 'yes' : fxOpts.auto !== 'no';
					if (idle && stir) { var at = t * 0.35; bx = 0.5 + 0.32 * Math.sin(at * 1.3); by = 0.5 + 0.28 * Math.sin(at * 2.1 + 1.0); }
					var fdx = bx - fl.px, fdy = by - fl.py; fl.px = bx; fl.py = by;
					if (REDUCE || fl.first || (idle && !stir) || Math.abs(fdx) + Math.abs(fdy) > 0.15) { fdx = 0; fdy = 0; }
					fl.first = false;
					built.fluid.step(renderer, bx, by, fdx, fdy, u.uResolution.value.x / (u.uResolution.value.y || 1));
				}
				// Ripple image: rings along the pointer's path, and drops by themselves.
				if (u.uDrops) {
					if (!idle && (t - pt.last) < 0.1) {
						var rdx = pt.x - rp.lx, rdy = pt.y - rp.ly;
						if (rdx * rdx + rdy * rdy > 0.0036 && t - rp.lt > 0.09) { addDrop(pt.x, pt.y, 0.6); rp.lx = pt.x; rp.ly = pt.y; rp.lt = t; }
					}
					var rain = fxOpts.rain || 'idle';
					if ((rain === 'always' || (rain === 'idle' && idle)) && t >= rp.next) {
						addDrop(0.15 + Math.random() * 0.7, 0.15 + Math.random() * 0.7, 0.5 + Math.random() * 0.4);
						rp.next = t + 0.7 + Math.random() * 0.8;
					}
				}
				if (cfg.scrollLink) {
					var sr = root.getBoundingClientRect();
					u.uScroll.value = 1 - Math.max(0, Math.min(1, (sr.top + sr.height) / (window.innerHeight + sr.height)));
				}
				if (cfg.preset === 'image_distort' && cfg.presetOpts && cfg.presetOpts.hover_only === 'yes') {
					var want = hoverActive * (parseFloat(cfg.presetOpts.strength) || 0.3);
					u.uP1.value += (want - u.uP1.value) * 0.08;
				}
				// Image Transitions: hold each image, then animate the crossfade and advance to the next.
				var txs = built.txState; // NOTE: not `s` — a `var s` here hoists and shadows the outer scale `s`.
				if (cfg.preset === 'image_transition' && txs && txs.list.length > 1) {
					if (txs.t0 === null) { txs.t0 = t; }
					if (txs.phase === 'hold') {
						if (t - txs.t0 >= txs.interval) { txs.phase = 'trans'; txs.t0 = t; }
					} else {
						var tpr = (t - txs.t0) / txs.duration;
						if (tpr >= 1) {
							txs.i = (txs.i + 1) % txs.list.length;
							u.uTexture.value = txs.list[txs.i];
							u.uTexB.value = txs.list[(txs.i + 1) % txs.list.length];
							u.uProgress.value = 0; txs.phase = 'hold'; txs.t0 = t;
						} else { u.uProgress.value = tpr; }
					}
				}
				renderer.render(scene, camera);
				return;
			}

			// ---- Image Particles: drive time + the cursor in plane space; no rotation/parallax. ----
			if (cfg.preset === 'image_particles') {
				built.uniforms.uTime.value = t;
				var vh = Math.tan(45 * Math.PI / 360) * camera.position.z; // visible half-height at z=0
				built.uniforms.uMouse.value.set(px * vh * camera.aspect, -py * vh);
				renderer.render(scene, camera);
				return;
			}

			// ---- Scroll-camera 3D scenes: move the camera along its path from the scroll progress. ----
			if (built.scene3d) {
				var prog;
				if (cfg.scrollLink) {
					var tr = root.getBoundingClientRect();
					prog = 1 - Math.max(0, Math.min(1, (tr.top + tr.height) / (window.innerHeight + tr.height)));
				} else {
					prog = (t * 0.03) % 1; // gentle auto motion when scroll-link is off
				}
				built.scene3d.frame(camera, prog, t, px, py);
				renderer.render(scene, camera);
				return;
			}

			// ---- Particles that change shape: the scroll sets the shape (eased toward it, so a flick of the wheel glides). ----
			if (built.morph) {
				var mr = root.getBoundingClientRect();
				var mp = 1 - Math.max(0, Math.min(1, (mr.top + mr.height) / (window.innerHeight + mr.height)));
				var mt = built.morph.steps * Math.max(0, Math.min(1, (mp - built.morph.start) / (built.morph.end - built.morph.start)));
				built.morph.u.value += (mt - built.morph.u.value) * (REDUCE ? 0 : 0.08);
			}

			// ---- 3D object path. ----
			if (built.uniforms) { built.uniforms.uTime.value = t * (0.15 + (cfg.noiseSpeed || 0) * 0.6); }
			var ps = cfg.pointerFollow ? (cfg.pointerStrength || 0) : 0;

			// Continuous auto-spin + a pointer-driven tilt offset.
			obj.rotation.y += (cfg.autoRotate || 0) * 0.005 + px * 0.01 * ps;
			obj.rotation.x = py * 0.5 * ps;

			var pr = cfg.parallax || 0;
			camera.position.x += ((px * 0.4 * pr) - camera.position.x) * 0.05;
			camera.position.y += ((-py * 0.3 * pr) - camera.position.y) * 0.05;
			camera.lookAt(0, 0, 0);

			if (cfg.scrollLink) {
				var r = root.getBoundingClientRect();
				var prog = 1 - Math.max(0, Math.min(1, (r.top + r.height) / (window.innerHeight + r.height)));
				obj.rotation.z = (prog - 0.5) * 0.6;
				obj.scale.setScalar(s * (1 + (prog - 0.5) * 0.12));
			}

			renderer.render(scene, camera);
		}

		// Every frame on the shared frame scheduler (window.upwAnimRaf) while running. stop() unsubscribes it (so it never
		// also returns false: a subscriber that removes itself AND returns false would make the scheduler drop another one).
		function loop() {
			if (!running) { return; }
			if (!document.body.contains(root)) { dispose(); return; }
			var now = clock.getElapsedTime();
			if (minDelta && (now - last) < minDelta) { return; }
			last = now;
			renderFrame();
		}

		function start() {
			if (running) { return; } running = true; window.upwAnimRaf.add(loop);
			if (built.video) { var pp = built.video.play(); if (pp && pp.catch) { pp.catch(function () {}); } }
		}
		function stop() { running = false; window.upwAnimRaf.remove(loop); if (built.video) { built.video.pause(); } }
		// Image effects: redraw once the picture (or the video's first frame) arrives while paused.
		if (built.ready) { built.ready.fn = function () { if (!running && !disposed) { renderFrame(); } }; }

		var disposed = false;
		function dispose() {
			if (disposed) { return; }
			disposed = true;
			stop();
			if (built.geometry) { built.geometry.dispose(); }
			if (built.material) { built.material.dispose(); }
			if (built.texture) { built.texture.dispose(); }
			if (built.txState && built.txState.list) { built.txState.list.forEach(function (tx) { if (tx && tx.dispose) { tx.dispose(); } }); }
			if (built.cleanup) { built.cleanup(); } // Image Tunnel: dispose its planes' geometry/materials/textures
			if (built.still) { built.still.dispose(); }
			if (built.fluid) { built.fluid.dispose(); }
			if (built.video) { built.video.pause(); built.video.removeAttribute('src'); built.video.load(); }
			if (ptTarget && onPt) { ptTarget.removeEventListener('pointermove', onPt); ptTarget.removeEventListener('pointerdown', onPt); }
			if (onPtLeave) { root.removeEventListener('pointerleave', onPtLeave); }
			if (env) { env.dispose(); }
			renderer.dispose();
			if (renderer.domElement && renderer.domElement.parentNode) { renderer.domElement.parentNode.removeChild(renderer.domElement); }
			LIVE = Math.max(0, LIVE - 1);
			removeInstance(root);
		}
		root.__webglDispose = dispose;
		INSTANCES.push({ root: root, dispose: dispose });
		ensureReaper();

		// Resize.
		if (window.ResizeObserver) {
			var ro = new ResizeObserver(function () { size(); if (!running) { renderFrame(); } });
			ro.observe(root);
		} else {
			window.addEventListener('resize', size);
		}

		// Reduce-motion (no poster): one static frame, no loop.
		// Image Particles keeps a (motionless) loop so the image still renders once it loads and the
		// cursor scatter — a deliberate interaction, not autoplay — still responds; others draw once.
		if (REDUCE && cfg.preset !== 'image_particles') { renderFrame(); return; }

		// Run only while in view; pause when the tab is hidden.
		// The engine's shared in-view watcher (window.upwInView; starts at once without IntersectionObserver).
		window.upwInView(root, function (v) { if (v) { start(); } else { stop(); } }, { threshold: 0.05 });
		document.addEventListener('visibilitychange', function () {
			if (document.hidden) { stop(); } else if ('IntersectionObserver' in window) {
				var r = root.getBoundingClientRect();
				if (r.bottom > 0 && r.top < window.innerHeight) { start(); }
			}
		});
	}

	function init() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-webgl]'), initOne);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }

	/* Re-init hook for surfaces that insert this element's markup after page load (the
	   block editor's preview, the Elementor editor's re-renders): they call every
	   window.fwShortcodeInit entry. The scan skips elements it has already set up, so
	   repeated calls are safe. */
	window.fwShortcodeInit = window.fwShortcodeInit || [];
	window.fwShortcodeInit.push( function () { init(); } );
})();
