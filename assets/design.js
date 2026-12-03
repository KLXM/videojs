// Design page: colour pickers ↔ text fields, presets, skin, live variables on the preview (CSSOM – no style
// attributes in the markup, CSP), background of the preview, CSS output. Without JavaScript the form works as is.
const form = document.querySelector('[data-videojs-design]');
const stage = document.querySelector('[data-videojs-stage]');
const output = document.querySelector('[data-videojs-css]');

if (form) {
    const inputs = [...form.querySelectorAll('[data-videojs-var]')];
    const valid = {
        color: /^(#[0-9a-f]{3}|#[0-9a-f]{6}|#[0-9a-f]{8}|(rgb|rgba|hsl|hsla|oklch)\([\d\s.,%/+-]{1,60}\))$/i,
        length: /^\d{1,3}(\.\d{1,3})?(px|rem|em|%)$/,
        font: /^[\w\s,"'.-]{1,200}$/u,
        keyword: /^[a-z-]{1,20}$/,
    };

    const apply = () => {
        const rules = [];
        for (const input of inputs) {
            const value = input.value.trim();
            const ok = value === '' || (valid[input.dataset.type] ?? /^[\w\s.#%(),-]{1,100}$/).test(value);
            input.toggleAttribute('aria-invalid', !ok);
            if (stage) {
                if (value !== '' && ok) {
                    stage.style.setProperty(input.dataset.videojsVar, value);
                } else {
                    stage.style.removeProperty(input.dataset.videojsVar);
                }
            }
            if (value !== '' && ok) {
                rules.push(input.dataset.videojsVar + ':' + value);
            }
            const swatch = form.querySelector('[data-videojs-swatch="' + input.id + '"]');
            if (swatch && /^#[0-9a-f]{6}$/i.test(value)) {
                swatch.value = value;
            }
        }
        if (output) {
            output.textContent = ':root{' + rules.join(';') + '}';
        }
    };

    const showSkin = (skin) => {
        document.querySelectorAll('[data-videojs-set]').forEach((set) => { set.hidden = set.dataset.videojsSet !== skin; });
    };

    form.addEventListener('input', (event) => {
        const t = event.target;
        if (t.matches('[data-videojs-swatch]')) {
            document.getElementById(t.dataset.videojsSwatch).value = t.value;
        }
        if (t.matches('[data-videojs-skin]')) {
            showSkin(t.value);
        }
        apply();
    });

    form.addEventListener('click', (event) => {
        const button = event.target.closest('[data-videojs-preset]');
        if (!button) {
            return;
        }
        const preset = JSON.parse(button.dataset.videojsPreset);
        // values fixed in code (disabled fields) stay as they are
        for (const input of inputs.filter((i) => !i.disabled)) {
            input.value = preset.vars[input.name.slice(5, -1)] ?? '';
        }
        const radio = form.querySelector('[data-videojs-skin][value="' + preset.skin + '"]:not(:disabled)');
        if (radio) {
            radio.checked = true;
            showSkin(preset.skin);
        }
        apply();
    });

    // the swatch is an aid for the mouse; keyboard users type the value (tabindex -1 in the markup)
    apply();
}

document.querySelectorAll('[data-videojs-bg]').forEach((button, _, all) => {
    button.addEventListener('click', () => {
        if (stage) {
            const dark = button.dataset.videojsBg === 'dark';
            stage.style.setProperty('background', dark ? '#111' : 'transparent');
            stage.style.setProperty('padding', dark ? '1rem' : '0');
            stage.style.setProperty('color-scheme', dark ? 'dark' : 'light');
        }
        all.forEach((b) => b.setAttribute('aria-pressed', b === button ? 'true' : 'false'));
    });
});
