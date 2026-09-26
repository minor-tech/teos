// resources/js/features/site/three-parts.js
// Only the parts of three.js the landing page's 3D scene uses, so the bundler can leave the rest out.
export { AmbientLight, BoxGeometry, Clock, Color, DirectionalLight, Mesh, MeshStandardMaterial, PerspectiveCamera, Scene, WebGLRenderer } from 'three';
