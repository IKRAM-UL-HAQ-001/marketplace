window.__REMARKET_CONFIG__ = {
    imageBaseUrl: @json($imageBaseUrl),
};
window.__REMARKET_REVERB__ = {
    key: @json(config('broadcasting.connections.reverb.key')),
    host: @json(config('broadcasting.connections.reverb.options.host')),
    port: @json(config('broadcasting.connections.reverb.options.port')),
    scheme: @json(config('broadcasting.connections.reverb.options.scheme')),
};
window.__REMARKET_FIREBASE__ = {
    apiKey: @json(config('services.firebase.web.apiKey')),
    authDomain: @json(config('services.firebase.web.authDomain')),
    projectId: @json(config('services.firebase.web.projectId')),
    storageBucket: @json(config('services.firebase.web.storageBucket')),
    messagingSenderId: @json(config('services.firebase.web.messagingSenderId')),
    appId: @json(config('services.firebase.web.appId')),
    vapidKey: @json(config('services.firebase.web.vapidKey')),
};
