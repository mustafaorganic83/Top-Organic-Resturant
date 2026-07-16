'use client';

import { useState, useEffect } from 'react';
import { useTranslations } from 'next-intl';
import { MenuItem, MenuCategory } from '@/types/pos';

interface MenuGridProps {
  onItemClick: (item: MenuItem, quantity?: number) => void;
}

export default function MenuGrid({ onItemClick }: MenuGridProps) {
  const t = useTranslations('pos');
  
  const [categories, setCategories] = useState<MenuCategory[]>([]);
  const [items, setItems] = useState<MenuItem[]>([]);
  const [selectedCategory, setSelectedCategory] = useState<string | null>(null);
  const [searchQuery, setSearchQuery] = useState('');

  useEffect(() => {
    loadCategories();
    loadMenuItems();
  }, []);

  const loadCategories = async () => {
    try {
      const response = await fetch('/api/menu/categories');
      const data = await response.json();
      setCategories(data);
    } catch (error) {
      console.error('Failed to load categories:', error);
    }
  };

  const loadMenuItems = async () => {
    try {
      const response = await fetch('/api/menu/items?available=true');
      const data = await response.json();
      setItems(data);
    } catch (error) {
      console.error('Failed to load menu items:', error);
    }
  };

  const filteredItems = items.filter(item => {
    const matchesCategory = !selectedCategory || item.category_id === selectedCategory;
    const matchesSearch = !searchQuery || 
      item.name.toLowerCase().includes(searchQuery.toLowerCase()) ||
      item.name_en?.toLowerCase().includes(searchQuery.toLowerCase());
    return matchesCategory && matchesSearch && item.is_available;
  });

  return (
    <div className="flex flex-col h-full">
      {/* Search Bar */}
      <div className="mb-4">
        <input
          type="text"
          placeholder={t('searchMenu')}
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          className="w-full px-4 py-3 text-lg border rounded-lg focus:ring-2 focus:ring-blue-500"
        />
      </div>

      {/* Category Tabs */}
      <div className="flex gap-2 mb-4 overflow-x-auto pb-2">
        <button
          onClick={() => setSelectedCategory(null)}
          className={`px-6 py-3 rounded-lg whitespace-nowrap font-medium transition-colors ${
            !selectedCategory
              ? 'bg-blue-600 text-white'
              : 'bg-gray-200 text-gray-700 hover:bg-gray-300'
          }`}
        >
          {t('allItems')}
        </button>
        {categories.map(category => (
          <button
            key={category.id}
            onClick={() => setSelectedCategory(category.id)}
            className={`px-6 py-3 rounded-lg whitespace-nowrap font-medium transition-colors ${
              selectedCategory === category.id
                ? 'bg-blue-600 text-white'
                : 'bg-gray-200 text-gray-700 hover:bg-gray-300'
            }`}
          >
            {category.name}
          </button>
        ))}
      </div>

      {/* Menu Items Grid */}
      <div className="flex-1 overflow-y-auto">
        <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
          {filteredItems.map(item => (
            <button
              key={item.id}
              onClick={() => onItemClick(item)}
              className="bg-white rounded-lg shadow hover:shadow-lg transition-shadow p-4 text-right active:scale-95"
            >
              {/* Image */}
              {item.image_url && (
                <div className="aspect-square bg-gray-100 rounded-lg mb-3 overflow-hidden">
                  <img
                    src={item.image_url}
                    alt={item.name}
                    className="w-full h-full object-cover"
                  />
                </div>
              )}

              {/* Name */}
              <h3 className="font-bold text-lg mb-1 line-clamp-2">{item.name}</h3>

              {/* Price */}
              <div className="flex items-baseline justify-between mt-2">
                <span className="text-2xl font-bold text-blue-600">
                  {item.price.toLocaleString('ar-IQ')}
                </span>
                <span className="text-sm text-gray-600">
                  {t('currency.iqd')}
                </span>
              </div>

              {/* Stock indicator */}
              {item.track_inventory && item.stock_quantity !== null && item.stock_quantity < 10 && (
                <div className="mt-2 text-xs text-orange-600 font-medium">
                  {t('lowStock')}: {item.stock_quantity}
                </div>
              )}
            </button>
          ))}
        </div>

        {filteredItems.length === 0 && (
          <div className="text-center py-12 text-gray-500">
            <p className="text-lg">{t('noItemsFound')}</p>
          </div>
        )}
      </div>
    </div>
  );
}
