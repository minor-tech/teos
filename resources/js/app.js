// resources/js/app.js
// Loaded once from the shared layout (Vite module scripts are deferred).

import $ from 'jquery';
import 'bootstrap/js/dist/alert';
import { initAppearance } from './shared/theme';
import { initToasts } from './shared/toast';
import { initMenus } from './shared/menus';
import { initSidebar } from './shared/sidebar';
import { initCharts } from './shared/charts';
import { initHeroScene } from './features/site/hero-scene';
import { initPasswordReveal } from './shared/password-reveal';
import { initSafeForms } from './shared/safe-form';
import { initSchoolSearch } from './features/signup/school-search';
import { initReviewGrids } from './shared/review-grid';
import { initScanUpload } from './features/scans/upload';
import { initScanStatus } from './features/scans/status';
import { initRegister } from './features/attendance/register';
import { initMarksGrid } from './features/assessments/marks';
import { initLessonNoteEditor } from './features/lesson-notes/editor';

$(() => {
    initAppearance();
    initToasts();
    initMenus();
    initSidebar();
    initSafeForms();
    initPasswordReveal();
    initSchoolSearch();
    initReviewGrids();
    initScanUpload();
    initScanStatus();
    initRegister();
    initMarksGrid();
    initLessonNoteEditor();
    initCharts();
    initHeroScene();
});
