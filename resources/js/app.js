import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.start();

// Global show/hide eye toggle for every password field in the application
const EYE_OPEN_SVG = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>';
const EYE_OFF_SVG = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>';

function enhancePasswordInputs(root = document) {
    root.querySelectorAll('input[type="password"]:not([data-pw-enhanced])').forEach((input) => {
        input.dataset.pwEnhanced = '1';
        const wrapper = document.createElement('div');
        wrapper.className = 'relative';

        // Transfer layout width classes onto the wrapper so inline forms keep exact alignment
        const widthClasses = Array.from(input.classList).filter((c) => /^w-|^flex-|^min-w-|^max-w-/.test(c));
        widthClasses.forEach((c) => {
            wrapper.classList.add(c);
            input.classList.remove(c);
        });
        input.classList.add('w-full', 'pr-9');

        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'absolute inset-y-0 right-0 flex items-center px-2.5 text-[#667085] hover:text-[#181D23] focus:outline-none cursor-pointer';
        btn.setAttribute('aria-label', 'Show password');
        btn.setAttribute('title', 'Show password');
        btn.innerHTML = EYE_OPEN_SVG;

        btn.addEventListener('click', () => {
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.innerHTML = showing ? EYE_OPEN_SVG : EYE_OFF_SVG;
            btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            btn.setAttribute('title', showing ? 'Show password' : 'Hide password');
            input.focus();
        });

        wrapper.appendChild(btn);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => enhancePasswordInputs());
} else {
    enhancePasswordInputs();
}
