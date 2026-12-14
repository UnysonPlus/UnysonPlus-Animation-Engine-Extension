Draco glTF decoder (draco_wasm_wrapper.js + draco_decoder.wasm), the glTF build shipped with three.js
(examples/jsm/libs/draco/gltf). Draco is (c) Google LLC, Apache License 2.0:
https://github.com/google/draco/blob/main/LICENSE

Model Viewer loads it from here (static.php sets ModelViewerElement.dracoDecoderLocation) when a model is
Draco-compressed, for example a GLB made with the AI Dev Kit's `blender glb`, so the page never fetches it
from a third-party server.
