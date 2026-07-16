import { test, expect } from '@playwright/test';
import { login } from './helpers';

test.describe('Super admin restaurant selector', () => {
  test('shows selector in navbar and gates integrations until a restaurant is picked', async ({ page }) => {
    await login(page, 'superAdmin');

    const selector = page.getByRole('combobox', { name: 'المطعم النشط' });
    await expect(selector).toBeVisible();

    await expect.poll(async () => selector.locator('option').count(), { timeout: 8_000 }).toBeGreaterThan(1);

    await selector.selectOption('');
    await page.goto('/integrations');
    await expect(page.getByText('اختر مطعمًا من القائمة في الأعلى')).toBeVisible();

    await selector.selectOption({ index: 1 });
    await expect(page.getByText('اختر مطعمًا من القائمة في الأعلى')).toBeHidden();
    await expect(page.getByRole('button', { name: 'WhatsApp' })).toBeVisible();
  });
});
