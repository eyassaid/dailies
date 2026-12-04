// localStorage key holding the Passport access token
export const TOKEN_KEY = 'token'

// localStorage key holding the theme preference: 'light' | 'dark' | 'system'
// (index.html reads the same key before the app loads to avoid a flash of the wrong theme)
export const THEME_KEY = 'theme'

// localStorage key holding the UI language: 'en' | 'ar'
// (index.html reads it before first paint to set <html lang dir>)
export const LOCALE_KEY = 'locale'
