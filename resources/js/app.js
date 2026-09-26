// resources/js/app.js
// Loaded once from the shared layout (Vite module scripts are deferred).

import $ from 'jquery';
import 'bootstrap/js/dist/alert';
import { initAppearance } from './shared/theme';
import { initToasts } from './shared/toast';
import { initMenus } from './shared/menus';
import { initCharts } from './shared/charts';
import { initHeroScene } from './features/site/hero-scene';
import { initWeekScene } from './features/today/week-scene';
import { initPasswordReveal } from './shared/password-reveal';
import { initSafeForms } from './shared/safe-form';
import { initSchoolSearch } from './features/signup/school-search';
import { initReviewGrids } from './shared/review-grid';
import { initScanUpload } from './features/scans/upload';
import { initScanStatus } from './features/scans/status';
import { initRegister } from './features/attendance/register';
import { initMarksGrid } from './features/assessments/marks';

$(() => {
    initAppearance();
    initToasts();
    initMenus();
    initSafeForms();
    initPasswordReveal();
    initSchoolSearch();
    initReviewGrids();
    initScanUpload();
    initScanStatus();
    initRegister();
    initMarksGrid();
    initCharts();
    initHeroScene();
    initWeekScene();
});
