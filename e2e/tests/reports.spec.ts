import { test, expect } from '@playwright/test';
import { login } from './helpers';

test.describe('Reports pages', () => {
  test.beforeEach(async ({ page }) => {
    await login(page, 'owner');
  });

  test('navigates across the four report tabs', async ({ page }) => {
    await page.goto('/reports/sales');
    await expect(page.getByRole('heading', { name: 'التقارير' })).toBeVisible();

    const tabs = page.locator('main').getByRole('link');

    await tabs.getByText('المنتجات', { exact: true }).click();
    await expect(page).toHaveURL(/\/reports\/products$/);
    await expect(page.getByRole('columnheader', { name: 'المنتج' })).toBeVisible();

    await tabs.getByText('المدفوعات', { exact: true }).click();
    await expect(page).toHaveURL(/\/reports\/payments$/);
    await expect(page.getByText('التوزيع حسب الطريقة')).toBeVisible();

    await tabs.getByText('الموظفون', { exact: true }).click();
    await expect(page).toHaveURL(/\/reports\/staff$/);
    await expect(page.getByRole('columnheader', { name: 'الموظف' })).toBeVisible();
  });

  test('sales report renders summary cards and reflects date filter changes', async ({ page }) => {
    await page.goto('/reports/sales');

    await expect(page.getByText('إجمالي المبيعات')).toBeVisible();
    await expect(page.getByText('عدد الطلبات')).toBeVisible();
    await expect(page.getByText('متوسط الطلب')).toBeVisible();
    await expect(page.getByText('إجمالي الضرائب')).toBeVisible();

    const fromInput = page.locator('input[type="date"]').first();
    const toInput = page.locator('input[type="date"]').nth(1);
    const today = new Date().toISOString().split('T')[0];
    await fromInput.fill(today);
    await toInput.fill(today);

    await expect(page.getByText('اتجاه المبيعات اليومية')).toBeVisible();
    await expect(page.getByText('المبيعات حسب نوع الطلب')).toBeVisible();
  });
});

test.describe('Loyalty page', () => {
  test.beforeEach(async ({ page }) => {
    await login(page, 'owner');
  });

  test('renders tiers distribution and top customers panel', async ({ page }) => {
    await page.goto('/loyalty');

    await expect(page.getByRole('heading', { name: 'برامج الولاء' })).toBeVisible();
    await expect(page.getByText('أعضاء الولاء')).toBeVisible();
    await expect(page.getByText('إجمالي النقاط')).toBeVisible();

    await expect(page.getByText('توزيع المستويات')).toBeVisible();
    for (const tier of ['برونزي', 'فضي', 'ذهبي', 'بلاتيني']) {
      await expect(page.getByText(tier).first()).toBeVisible();
    }

    await expect(page.getByText('أفضل 10 عملاء بالنقاط')).toBeVisible();
  });
});
