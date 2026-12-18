{
  "/api": {
    "target": "[[ options.containerization == 'docker' ? 'http://localhost:8080' : 'http://127.0.0.1:8000' ]]",
    "secure": false,
    "changeOrigin": true
  }
}
