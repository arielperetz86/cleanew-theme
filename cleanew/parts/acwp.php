<?php defined( 'ABSPATH' ) || exit; ?>
<div  id="acwp-toolbar-btn-wrap" class=" ">
        <button type="button" id="acwp-toolbar-btn" tabindex="0" aria-label="פתיחה וסגירה של תפריט הנגישות">
            <svg xmlns="http://www.w3.org/2000/svg" focusable="false" style="transform: rotate(360deg);" width="1em" height="1em" preserveAspectRatio="xMidYMid meet" viewBox="0 0 20 20">
                <path d="M10 2.6c.83 0 1.5.67 1.5 1.5s-.67 1.51-1.5 1.51c-.82 0-1.5-.68-1.5-1.51s.68-1.5 1.5-1.5zM3.4 7.36c0-.65 6.6-.76 6.6-.76s6.6.11 6.6.76s-4.47 1.4-4.47 1.4s1.69 8.14 1.06 8.38c-.62.24-3.19-5.19-3.19-5.19s-2.56 5.43-3.18 5.19c-.63-.24 1.06-8.38 1.06-8.38S3.4 8.01 3.4 7.36z" fill="currentColor"></path>
            </svg>
        </button>
    </div>
    
    <div  id="acwp-toolbar" class="acwp-toolbar   acwp-style-default" aria-label="פתיחה וסגירה של תפריט הנגישות">
        <div  id="acwp-toolbar-module">
                <div  class="acwp-heading">
        <p class="acwp-title">תפריט נגישות</p>
        <button type="button" id="acwp-close-toolbar">
            <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></i>
            <span class="sr-only">פתיחה וסגירה של תפריט הנגישות</span>
        </button>
    </div>
                
            <div  class="acwp-togglers">
                    <div class="acwp-toggler acwp-toggler-keyboard">
        <label for="acwp-toggler-keyboard" tabindex="0" data-name="keyboard">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M20 5H4c-1.1 0-1.99.9-1.99 2L2 17c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm-9 3h2v2h-2V8zm0 3h2v2h-2v-2zM8 8h2v2H8V8zm0 3h2v2H8v-2zm-1 2H5v-2h2v2zm0-3H5V8h2v2zm9 7H8v-2h8v2zm0-4h-2v-2h2v2zm0-3h-2V8h2v2zm3 3h-2v-2h2v2zm0-3h-2V8h2v2z"/></svg></i>
                        <span>ניווט מקלדת</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-keyboard" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
        <div class="acwp-toggler acwp-toggler-animations">
        <label for="acwp-toggler-animations" tabindex="0" data-name="animations">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46A11.804 11.804 0 0 0 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78 3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/></svg></i>
                        <span>ביטול אנימציות / הבהובים</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-animations" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
        <div class="acwp-toggler acwp-toggler-contrast">
        <label for="acwp-toggler-contrast" tabindex="0" data-name="contrast">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M11.1 12.08c-2.33-4.51-.5-8.48.53-10.07C6.27 2.2 1.98 6.59 1.98 12c0 .14.02.28.02.42.62-.27 1.29-.42 2-.42 1.66 0 3.18.83 4.1 2.15A4.01 4.01 0 0 1 11 18c0 1.52-.87 2.83-2.12 3.51.98.32 2.03.5 3.11.5 3.5 0 6.58-1.8 8.37-4.52-2.36.23-6.98-.97-9.26-5.41z"/><path fill="currentColor" d="M7 16h-.18C6.4 14.84 5.3 14 4 14c-1.66 0-3 1.34-3 3s1.34 3 3 3h3c1.1 0 2-.9 2-2s-.9-2-2-2z"/></svg></i>
                        <span>Contrast</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-contrast" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
        <div class="acwp-toggler acwp-toggler-incfont">
        <label for="acwp-toggler-incfont" tabindex="0" data-name="incfont">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M9 4v3h5v12h3V7h5V4H9zm-6 8h3v7h3v-7h3V9H3v3z"/></svg></i>
                        <span>הגדלת טקסט</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-incfont" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
        <div class="acwp-toggler acwp-toggler-decfont">
        <label for="acwp-toggler-decfont" tabindex="0" data-name="decfont">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M2.5 4v3h5v12h3V7h5V4h-13zm19 5h-9v3h3v7h3v-7h3V9z"/></svg></i>
                        <span>הקטנת טקסט</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-decfont" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
        <div class="acwp-toggler acwp-toggler-readable">
        <label for="acwp-toggler-readable" tabindex="0" data-name="readable">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M9.93 13.5h4.14L12 7.98zM20 2H4c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-4.05 16.5-1.14-3H9.17l-1.12 3H5.96l5.11-13h1.86l5.11 13h-2.09z"/></svg></i>
                        <span>גופן קריא</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-readable" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
        <div class="acwp-toggler acwp-toggler-marktitles">
        <label for="acwp-toggler-marktitles" tabindex="0" data-name="marktitles">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M5 4v3h5.5v12h3V7H19V4z"/></svg></i>
                        <span>סימון כותרות</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-marktitles" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
        <div class="acwp-toggler acwp-toggler-underline">
        <label for="acwp-toggler-underline" tabindex="0" data-name="underline">
                        <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/></svg></i>
                        <span>סימון קישורים ולחצנים</span>
                        <div class="acwp-switcher">
                <input type="checkbox" id="acwp-toggler-underline" hidden />
                <div class="acwp-switch"></div>
            </div>
                    </label>
    </div>
                </div>
            
                <div  class="acwp-footer">
        <ul>
                                                <li>מופעל ב <i class="material-icons" aria-hidden="true"><svg viewBox="0 0 24 24" width="1em" height="1em" focusable="false" aria-hidden="true"><path fill="currentColor" d="m12 21.35-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></i><span class="sr-only">אהבה</span> ע״י <a href="https://amitmoreno.com/" target="_blank" rel="noopener">עמית מורנו</a></li>
        </ul>
    </div>
            </div>
    </div>
<style>body #acwp-toolbar-btn-wrap {top: 120px; left: 20px;}.acwp-toolbar{top: -100vh; left: 20px;}.acwp-toolbar.acwp-toolbar-show{top: 55px;}</style>
