self.firebaseConfig = {
    apiKey: @json(config('services.firebase.web.apiKey')),
    authDomain: @json(config('services.firebase.web.authDomain')),
    projectId: @json(config('services.firebase.web.projectId')),
    storageBucket: @json(config('services.firebase.web.storageBucket')),
    messagingSenderId: @json(config('services.firebase.web.messagingSenderId')),
    appId: @json(config('services.firebase.web.appId')),
};
