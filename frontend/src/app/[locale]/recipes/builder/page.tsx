'use client';

import { useState, useEffect } from 'react';
import { useTranslations } from 'next-intl';
import { Plus, Save, Calculator, FileText } from 'lucide-react';
import IngredientSelector from '@/components/recipe/IngredientSelector';
import RecipeSteps from '@/components/recipe/RecipeSteps';
import CostSummary from '@/components/recipe/CostSummary';
import NutritionSummary from '@/components/recipe/NutritionSummary';

export default function RecipeBuilderPage() {
  const t = useTranslations('recipe');
  
  const [recipe, setRecipe] = useState({
    name: '',
    name_en: '',
    description: '',
    type: 'menu_item',
    yield_quantity: 1,
    yield_unit: 'portion',
    portions: 1,
    prep_time: 0,
    cook_time: 0,
    ingredients: [],
    steps: [],
  });

  const [ingredients, setIngredients] = useState([]);
  const [costs, setCosts] = useState(null);
  const [nutrition, setNutrition] = useState(null);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    loadIngredients();
  }, []);

  useEffect(() => {
    if (recipe.ingredients.length > 0) {
      calculateCostsPreview();
      calculateNutritionPreview();
    }
  }, [recipe.ingredients]);

  const loadIngredients = async () => {
    try {
      const response = await fetch('/api/recipes/ingredients');
      const data = await response.json();
      setIngredients(data.data || data);
    } catch (error) {
      console.error('Failed to load ingredients:', error);
    }
  };

  const addIngredient = (ingredient: any) => {
    setRecipe(prev => ({
      ...prev,
      ingredients: [
        ...prev.ingredients,
        {
          ingredient_id: ingredient.id,
          name: ingredient.name,
          quantity: 0,
          unit: ingredient.base_unit,
          unit_cost: ingredient.unit_cost,
          waste_percentage: ingredient.waste_percentage || 0,
        },
      ],
    }));
  };

  const updateIngredient = (index: number, field: string, value: any) => {
    setRecipe(prev => ({
      ...prev,
      ingredients: prev.ingredients.map((ing, i) =>
        i === index ? { ...ing, [field]: value } : ing
      ),
    }));
  };

  const removeIngredient = (index: number) => {
    setRecipe(prev => ({
      ...prev,
      ingredients: prev.ingredients.filter((_, i) => i !== index),
    }));
  };

  const addStep = () => {
    setRecipe(prev => ({
      ...prev,
      steps: [
        ...prev.steps,
        {
          step: prev.steps.length + 1,
          instruction: '',
          time: 0,
        },
      ],
    }));
  };

  const updateStep = (index: number, field: string, value: any) => {
    setRecipe(prev => ({
      ...prev,
      steps: prev.steps.map((step, i) =>
        i === index ? { ...step, [field]: value } : step
      ),
    }));
  };

  const calculateCostsPreview = () => {
    const ingredientCost = recipe.ingredients.reduce((sum, ing) => {
      const cost = (ing.quantity || 0) * (ing.unit_cost || 0);
      return sum + cost;
    }, 0);

    const totalTime = (recipe.prep_time || 0) + (recipe.cook_time || 0);
    const laborCost = totalTime * 500; // 500 IQD per minute
    const overheadCost = (ingredientCost + laborCost) * 0.1;
    const totalCost = ingredientCost + laborCost + overheadCost;
    const costPerPortion = recipe.portions > 0 ? totalCost / recipe.portions : 0;

    setCosts({
      ingredient_cost: ingredientCost,
      labor_cost: laborCost,
      overhead_cost: overheadCost,
      total_cost: totalCost,
      cost_per_portion: costPerPortion,
    });
  };

  const calculateNutritionPreview = () => {
    // Simplified calculation
    let calories = 0;
    let protein = 0;
    let carbs = 0;
    let fat = 0;

    recipe.ingredients.forEach(ing => {
      const ingredient = ingredients.find(i => i.id === ing.ingredient_id);
      if (ingredient) {
        const factor = (ing.quantity || 0) / 100;
        calories += (ingredient.calories || 0) * factor;
        protein += (ingredient.protein || 0) * factor;
        carbs += (ingredient.carbs || 0) * factor;
        fat += (ingredient.fat || 0) * factor;
      }
    });

    setNutrition({
      total_calories: calories,
      total_protein: protein,
      total_carbs: carbs,
      total_fat: fat,
      calories_per_portion: recipe.portions > 0 ? calories / recipe.portions : 0,
      protein_per_portion: recipe.portions > 0 ? protein / recipe.portions : 0,
      carbs_per_portion: recipe.portions > 0 ? carbs / recipe.portions : 0,
      fat_per_portion: recipe.portions > 0 ? fat / recipe.portions : 0,
    });
  };

  const handleSave = async () => {
    setSaving(true);
    try {
      const response = await fetch('/api/recipes', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          ...recipe,
          restaurant_id: 'your-restaurant-id', // Get from context
        }),
      });

      if (response.ok) {
        alert(t('recipeSaved'));
        // Redirect or reset form
      }
    } catch (error) {
      console.error('Failed to save recipe:', error);
      alert(t('saveFailed'));
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 p-6" dir="rtl">
      <div className="max-w-7xl mx-auto">
        {/* Header */}
        <div className="mb-6 flex justify-between items-center">
          <div>
            <h1 className="text-3xl font-bold text-gray-900">{t('recipeBuilder')}</h1>
            <p className="text-gray-600 mt-1">{t('createNewRecipe')}</p>
          </div>
          <button
            onClick={handleSave}
            disabled={saving}
            className="flex items-center gap-2 bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 disabled:bg-gray-400"
          >
            <Save size={20} />
            {saving ? t('saving') : t('saveRecipe')}
          </button>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Main Form */}
          <div className="lg:col-span-2 space-y-6">
            {/* Basic Info */}
            <div className="bg-white rounded-lg shadow p-6">
              <h2 className="text-xl font-bold mb-4">{t('basicInfo')}</h2>
              <div className="grid grid-cols-2 gap-4">
                <div className="col-span-2">
                  <label className="block text-sm font-medium mb-2">{t('name')}</label>
                  <input
                    type="text"
                    value={recipe.name}
                    onChange={(e) => setRecipe({ ...recipe, name: e.target.value })}
                    className="w-full px-4 py-2 border rounded-lg"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium mb-2">{t('yieldQuantity')}</label>
                  <input
                    type="number"
                    value={recipe.yield_quantity}
                    onChange={(e) => setRecipe({ ...recipe, yield_quantity: Number(e.target.value) })}
                    className="w-full px-4 py-2 border rounded-lg"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium mb-2">{t('portions')}</label>
                  <input
                    type="number"
                    value={recipe.portions}
                    onChange={(e) => setRecipe({ ...recipe, portions: Number(e.target.value) })}
                    className="w-full px-4 py-2 border rounded-lg"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium mb-2">{t('prepTime')}</label>
                  <input
                    type="number"
                    value={recipe.prep_time}
                    onChange={(e) => setRecipe({ ...recipe, prep_time: Number(e.target.value) })}
                    className="w-full px-4 py-2 border rounded-lg"
                    placeholder={t('minutes')}
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium mb-2">{t('cookTime')}</label>
                  <input
                    type="number"
                    value={recipe.cook_time}
                    onChange={(e) => setRecipe({ ...recipe, cook_time: Number(e.target.value) })}
                    className="w-full px-4 py-2 border rounded-lg"
                    placeholder={t('minutes')}
                  />
                </div>
              </div>
            </div>

            {/* Ingredients */}
            <div className="bg-white rounded-lg shadow p-6">
              <div className="flex justify-between items-center mb-4">
                <h2 className="text-xl font-bold">{t('ingredients')}</h2>
              </div>
              
              <IngredientSelector
                ingredients={ingredients}
                selectedIngredients={recipe.ingredients}
                onAdd={addIngredient}
                onUpdate={updateIngredient}
                onRemove={removeIngredient}
              />
            </div>

            {/* Steps */}
            <div className="bg-white rounded-lg shadow p-6">
              <div className="flex justify-between items-center mb-4">
                <h2 className="text-xl font-bold">{t('preparationSteps')}</h2>
                <button
                  onClick={addStep}
                  className="flex items-center gap-2 text-blue-600 hover:text-blue-700"
                >
                  <Plus size={20} />
                  {t('addStep')}
                </button>
              </div>

              <RecipeSteps
                steps={recipe.steps}
                onUpdate={updateStep}
              />
            </div>
          </div>

          {/* Sidebar */}
          <div className="space-y-6">
            {/* Cost Summary */}
            {costs && <CostSummary costs={costs} />}

            {/* Nutrition Summary */}
            {nutrition && <NutritionSummary nutrition={nutrition} />}
          </div>
        </div>
      </div>
    </div>
  );
}
