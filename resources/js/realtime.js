import './echo';

window.Echo.channel('hostings').listen('.hosting.changed', (event) => {
    window.dispatchEvent(new CustomEvent('hosting.changed', { detail: event }));
    console.info('[reverb] hosting.changed', event);
});
