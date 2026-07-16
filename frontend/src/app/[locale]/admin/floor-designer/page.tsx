'use client';

import { useState, useRef, useCallback } from 'react';
import { useTranslations } from 'next-intl';
import { DndContext, DragEndEvent, useDraggable, useDroppable } from '@dnd-kit/core';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import { 
  Square, 
  Circle, 
  Minus, 
  Plus,
  Save,
  Download,
  Upload,
  Trash2,
  Grid,
  ZoomIn,
  ZoomOut,
  Undo,
  Redo
} from 'lucide-react';

interface Table {
  id: string;
  number: string;
  shape: 'square' | 'rectangle' | 'circle' | 'oval';
  capacity: number;
  x: number;
  y: number;
  width: number;
  height: number;
  rotation: number;
  areaId?: string;
}

interface FloorArea {
  id: string;
  name: string;
  type: 'indoor' | 'outdoor' | 'vip' | 'private';
  color: string;
  x: number;
  y: number;
  width: number;
  height: number;
}

export default function FloorDesignerPage() {
  const t = useTranslations('floorDesigner');
  
  const [tables, setTables] = useState<Table[]>([]);
  const [areas, setAreas] = useState<FloorArea[]>([]);
  const [selectedTool, setSelectedTool] = useState<'select' | 'table' | 'area'>('select');
  const [selectedShape, setSelectedShape] = useState<Table['shape']>('square');
  const [gridSize, setGridSize] = useState(50);
  const [showGrid, setShowGrid] = useState(true);
  const [zoom, setZoom] = useState(1);
  const canvasRef = useRef<HTMLDivElement>(null);

  // Add table to canvas
  const addTable = useCallback((x: number, y: number) => {
    const newTable: Table = {
      id: `table-${Date.now()}`,
      number: `T-${tables.length + 1}`,
      shape: selectedShape,
      capacity: 4,
      x: Math.round(x / gridSize) * gridSize,
      y: Math.round(y / gridSize) * gridSize,
      width: 100,
      height: selectedShape === 'rectangle' ? 150 : 100,
      rotation: 0,
    };
    
    setTables([...tables, newTable]);
  }, [tables, selectedShape, gridSize]);

  // Add area to canvas
  const addArea = useCallback((x: number, y: number) => {
    const newArea: FloorArea = {
      id: `area-${Date.now()}`,
      name: `Area ${areas.length + 1}`,
      type: 'indoor',
      color: '#3b82f6',
      x: Math.round(x / gridSize) * gridSize,
      y: Math.round(y / gridSize) * gridSize,
      width: 300,
      height: 300,
    };
    
    setAreas([...areas, newArea]);
  }, [areas, gridSize]);

  // Handle canvas click
  const handleCanvasClick = (e: React.MouseEvent<HTMLDivElement>) => {
    if (selectedTool === 'select') return;

    const rect = canvasRef.current?.getBoundingClientRect();
    if (!rect) return;

    const x = (e.clientX - rect.left) / zoom;
    const y = (e.clientY - rect.top) / zoom;

    if (selectedTool === 'table') {
      addTable(x, y);
    } else if (selectedTool === 'area') {
      addArea(x, y);
    }
  };

  // Render table shape
  const renderTableShape = (table: Table) => {
    const shapeProps = {
      className: "fill-blue-100 stroke-blue-500 stroke-2 cursor-move hover:fill-blue-200",
    };

    switch (table.shape) {
      case 'circle':
        return (
          <circle
            cx={table.width / 2}
            cy={table.height / 2}
            r={table.width / 2}
            {...shapeProps}
          />
        );
      case 'oval':
        return (
          <ellipse
            cx={table.width / 2}
            cy={table.height / 2}
            rx={table.width / 2}
            ry={table.height / 2}
            {...shapeProps}
          />
        );
      default:
        return (
          <rect
            width={table.width}
            height={table.height}
            rx={8}
            {...shapeProps}
          />
        );
    }
  };

  // Save floor plan
  const saveFloorPlan = async () => {
    const floorPlanData = {
      design_data: {
        tables,
        areas,
        gridSize,
      },
    };

    // API call to save
    console.log('Saving floor plan:', floorPlanData);
  };

  return (
    <div className="h-screen flex flex-col bg-gray-50" dir="rtl">
      {/* Header */}
      <div className="bg-white border-b px-6 py-4">
        <div className="flex items-center justify-between">
          <h1 className="text-2xl font-bold text-gray-900">{t('title')}</h1>
          
          <div className="flex items-center gap-2">
            <Button onClick={() => setZoom(zoom - 0.1)} disabled={zoom <= 0.5}>
              <ZoomOut className="w-4 h-4" />
            </Button>
            <span className="text-sm font-medium">{Math.round(zoom * 100)}%</span>
            <Button onClick={() => setZoom(zoom + 0.1)} disabled={zoom >= 2}>
              <ZoomIn className="w-4 h-4" />
            </Button>
            
            <div className="w-px h-6 bg-gray-300 mx-2" />
            
            <Button variant="outline">
              <Undo className="w-4 h-4 mr-2" />
              {t('undo')}
            </Button>
            <Button variant="outline">
              <Redo className="w-4 h-4 mr-2" />
              {t('redo')}
            </Button>
            
            <div className="w-px h-6 bg-gray-300 mx-2" />
            
            <Button variant="outline">
              <Upload className="w-4 h-4 mr-2" />
              {t('import')}
            </Button>
            <Button variant="outline">
              <Download className="w-4 h-4 mr-2" />
              {t('export')}
            </Button>
            <Button onClick={saveFloorPlan}>
              <Save className="w-4 h-4 mr-2" />
              {t('save')}
            </Button>
          </div>
        </div>
      </div>

      <div className="flex-1 flex overflow-hidden">
        {/* Toolbar */}
        <div className="w-64 bg-white border-r p-4 overflow-y-auto">
          <div className="space-y-6">
            {/* Tools */}
            <div>
              <h3 className="font-semibold mb-3">{t('tools')}</h3>
              <div className="grid grid-cols-2 gap-2">
                <Button
                  variant={selectedTool === 'select' ? 'default' : 'outline'}
                  onClick={() => setSelectedTool('select')}
                  className="w-full"
                >
                  {t('select')}
                </Button>
                <Button
                  variant={selectedTool === 'table' ? 'default' : 'outline'}
                  onClick={() => setSelectedTool('table')}
                  className="w-full"
                >
                  {t('addTable')}
                </Button>
                <Button
                  variant={selectedTool === 'area' ? 'default' : 'outline'}
                  onClick={() => setSelectedTool('area')}
                  className="w-full col-span-2"
                >
                  {t('addArea')}
                </Button>
              </div>
            </div>

            {/* Table Shapes */}
            {selectedTool === 'table' && (
              <div>
                <h3 className="font-semibold mb-3">{t('tableShape')}</h3>
                <div className="grid grid-cols-2 gap-2">
                  {(['square', 'rectangle', 'circle', 'oval'] as const).map((shape) => (
                    <Button
                      key={shape}
                      variant={selectedShape === shape ? 'default' : 'outline'}
                      onClick={() => setSelectedShape(shape)}
                      className="w-full"
                    >
                      {t(shape)}
                    </Button>
                  ))}
                </div>
              </div>
            )}

            {/* Grid Settings */}
            <div>
              <h3 className="font-semibold mb-3">{t('gridSettings')}</h3>
              <div className="space-y-2">
                <div className="flex items-center justify-between">
                  <label className="text-sm">{t('showGrid')}</label>
                  <input
                    type="checkbox"
                    checked={showGrid}
                    onChange={(e) => setShowGrid(e.target.checked)}
                    className="rounded"
                  />
                </div>
                <div>
                  <label className="text-sm block mb-1">{t('gridSize')}</label>
                  <Input
                    type="number"
                    value={gridSize}
                    onChange={(e) => setGridSize(Number(e.target.value))}
                    min={10}
                    max={100}
                    step={10}
                  />
                </div>
              </div>
            </div>

            {/* Tables List */}
            <div>
              <h3 className="font-semibold mb-3">{t('tables')} ({tables.length})</h3>
              <div className="space-y-2 max-h-64 overflow-y-auto">
                {tables.map((table) => (
                  <Card key={table.id} className="p-2 text-sm">
                    <div className="flex justify-between items-center">
                      <span>{table.number}</span>
                      <Button
                        size="sm"
                        variant="ghost"
                        onClick={() => setTables(tables.filter(t => t.id !== table.id))}
                      >
                        <Trash2 className="w-4 h-4" />
                      </Button>
                    </div>
                  </Card>
                ))}
              </div>
            </div>
          </div>
        </div>

        {/* Canvas */}
        <div className="flex-1 overflow-auto p-4 bg-gray-100">
          <div
            ref={canvasRef}
            onClick={handleCanvasClick}
            className="relative bg-white rounded-lg shadow-lg mx-auto"
            style={{
              width: 1200 * zoom,
              height: 800 * zoom,
              backgroundImage: showGrid 
                ? `linear-gradient(#e5e7eb 1px, transparent 1px), linear-gradient(90deg, #e5e7eb 1px, transparent 1px)`
                : 'none',
              backgroundSize: showGrid ? `${gridSize * zoom}px ${gridSize * zoom}px` : 'auto',
              cursor: selectedTool !== 'select' ? 'crosshair' : 'default',
            }}
          >
            <svg width="100%" height="100%" className="absolute top-0 left-0">
              {/* Render Areas */}
              {areas.map((area) => (
                <g key={area.id} transform={`translate(${area.x * zoom}, ${area.y * zoom})`}>
                  <rect
                    width={area.width * zoom}
                    height={area.height * zoom}
                    fill={area.color}
                    fillOpacity={0.1}
                    stroke={area.color}
                    strokeWidth={2}
                    strokeDasharray="5,5"
                    rx={8}
                  />
                  <text
                    x={10 * zoom}
                    y={20 * zoom}
                    fill={area.color}
                    fontSize={14 * zoom}
                    fontWeight="bold"
                  >
                    {area.name}
                  </text>
                </g>
              ))}

              {/* Render Tables */}
              {tables.map((table) => (
                <g key={table.id} transform={`translate(${table.x * zoom}, ${table.y * zoom})`}>
                  {renderTableShape({ ...table, width: table.width * zoom, height: table.height * zoom })}
                  <text
                    x={(table.width * zoom) / 2}
                    y={(table.height * zoom) / 2}
                    textAnchor="middle"
                    dominantBaseline="middle"
                    fill="#1e40af"
                    fontSize={14 * zoom}
                    fontWeight="bold"
                  >
                    {table.number}
                  </text>
                </g>
              ))}
            </svg>
          </div>
        </div>
      </div>
    </div>
  );
}
