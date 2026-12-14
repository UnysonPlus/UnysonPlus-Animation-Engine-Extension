three.min.js: three.js r149 (MIT), the global THREE every WebGL Object preset uses.

webgl-gltf.min.js: three.js r149's GLTFLoader, DRACOLoader and RoomEnvironment (MIT, Copyright 2010-2023 three.js
authors), bundled against the global THREE above (no second copy of three.js), so they become THREE.GLTFLoader,
THREE.DRACOLoader and THREE.RoomEnvironment. Product Orbit loads it only when it has a 3D model. Draco models are
decoded with the copy in ../../../../model-viewer/static/js/vendor/draco/ (Apache-2.0).

Rebuild (from a folder with three@0.149.0 and esbuild installed):
  entry.js:
    import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
    import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js';
    import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
    window.THREE.GLTFLoader = GLTFLoader; window.THREE.DRACOLoader = DRACOLoader; window.THREE.RoomEnvironment = RoomEnvironment;
  build.mjs: esbuild.build({ entryPoints: ['entry.js'], bundle: true, minify: true, format: 'iife', legalComments: 'eof',
    outfile: 'webgl-gltf.min.js', define: { 'import.meta.url': '"https://unysonplus.invalid/three/"' },
    plugins: [ a plugin resolving 'three' to a module whose contents are `module.exports = window.THREE;` ] })
