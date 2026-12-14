explore-three.min.js: three.js r186 (MIT, Copyright 2010-2025 three.js authors) with its GLTFLoader, DRACOLoader and
RoomEnvironment, bundled by esbuild into one file that sets window.UPW_THREE = { THREE, GLTFLoader, DRACOLoader,
RoomEnvironment }. The Explorable Scene element loads it only when a scene comes near the screen. Draco models are
decoded with the copy in ../../../../model-viewer/static/js/vendor/draco/ (Apache-2.0).

Rebuild (from a folder with three@0.186 installed):
  entry.js:
    import * as THREE from 'three';
    import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
    import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js';
    import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
    window.UPW_THREE = { THREE, GLTFLoader, DRACOLoader, RoomEnvironment };
  esbuild entry.js --bundle --minify --format=iife --legal-comments=eof --outfile=explore-three.min.js \
    --define:import.meta.url=\"https://unysonplus.invalid/three/\"   (DRACOLoader builds default paths from it; unused)
