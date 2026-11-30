/**
 * Theme Manager — light / dark toggle
 * Persists to localStorage key: 'nx-theme'
 * Applies `data-theme` on <html>; also toggles class `dark` for color-scheme.
 */

const STORAGE_KEY  = 'nx-theme';
const DARK_THEME   = 'dark';
const LIGHT_THEME  = 'light';

/** Return current active theme */
function getTheme() {
  return localStorage.getItem(STORAGE_KEY) || DARK_THEME;
}

/** Apply theme to <html> element */
function applyTheme(theme) {
  const html = document.documentElement;
  html.setAttribute('data-theme', theme);

  if (theme === DARK_THEME) {
    html.classList.add('dark');
    html.style.colorScheme = 'dark';
  } else {
    html.classList.remove('dark');
    html.style.colorScheme = 'light';
  }

  // Update all toggle buttons
  updateToggleButtons(theme);
}

/** Sync all [data-theme-toggle] buttons to current theme */
function updateToggleButtons(theme) {
  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    const iconSun  = btn.querySelector('[data-theme-icon="sun"]');
    const iconMoon = btn.querySelector('[data-theme-icon="moon"]');
    const label    = btn.querySelector('[data-theme-label]');

    if (theme === DARK_THEME) {
      // Currently dark → clicking will switch to light → show sun icon
      if (iconSun)  iconSun.classList.remove('hidden');
      if (iconMoon) iconMoon.classList.add('hidden');
      if (label)    label.textContent = 'Light Mode';
    } else {
      // Currently light → clicking will switch to dark → show moon icon
      if (iconSun)  iconSun.classList.add('hidden');
      if (iconMoon) iconMoon.classList.remove('hidden');
      if (label)    label.textContent = 'Dark Mode';
    }
  });
}

/** Toggle between dark ↔ light */
function toggleTheme() {
  const next = getTheme() === DARK_THEME ? LIGHT_THEME : DARK_THEME;
  localStorage.setItem(STORAGE_KEY, next);
  applyTheme(next);
}

/** Init: apply saved theme + bind all toggle buttons */
export function initTheme() {
  applyTheme(getTheme());

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-theme-toggle]');
    if (btn) toggleTheme();
  });
}

/**
 * Must be called in <head> (inline script) BEFORE first paint to avoid flash.
 * Returns the script string to embed.
 */
export const themeInitScript = `
(function(){
  var t = localStorage.getItem('${STORAGE_KEY}') || '${DARK_THEME}';
  var h = document.documentElement;
  h.setAttribute('data-theme', t);
  if(t==='${DARK_THEME}'){ h.classList.add('dark'); h.style.colorScheme='dark'; }
  else { h.classList.remove('dark'); h.style.colorScheme='light'; }
})();
`;
