import React from 'react';
import {createRoot} from 'react-dom/client';
import '../css/messenger.css';
import App from './App.jsx';
import {registerServiceWorker} from './lib/serviceWorker.js';

registerServiceWorker();
createRoot(document.getElementById('react-root')).render(<App/>);
