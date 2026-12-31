// Token CSRF untuk fetch manual; dibaca dari cookie karena meta di halaman jadi basi setelah login
export const xsrf = () => decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
