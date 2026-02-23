import React from 'react';
import { createRoot } from 'react-dom/client';

function App() {
    return (
        <div className="p-6">
            <h1 className="text-2xl font-bold">Laravel + React</h1>
            <p>Welcome to your new application.</p>
        </div>
    );
}

const container = document.getElementById('app');
if (container) {
    const root = createRoot(container);
    root.render(<App />);
}
