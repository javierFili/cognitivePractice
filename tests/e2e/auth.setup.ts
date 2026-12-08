import { test as setup } from '@playwright/test';
import { STORAGE_STATE } from '../../playwright.config';
import { login } from './support';

setup('authenticate the E2E learner', async ({ page }) => {
    await login(page);
    await page.context().storageState({ path: STORAGE_STATE });
});
