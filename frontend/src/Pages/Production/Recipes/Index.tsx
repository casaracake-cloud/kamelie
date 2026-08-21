import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { ChefHat, Search, Plus, X, ArrowLeft, Trash2, Printer } from 'lucide-react';
import { useState, useEffect, useMemo } from 'react';
import axios from 'axios';

const PRODUCTION_CATEGORIES = [
    'Masas',
    'Toppings y rellenos',
    'Galletas',
    'Brownies',
    'Bizcochuelos',
    'Tortas',
    'Otros',
];

export default function Recipes() {
    const [recipes, setRecipes] = useState<any[]>([]);
    const [products, setProducts] = useState<any[]>([]);
    const [rawMaterials, setRawMaterials] = useState<any[]>([]);
    const [stockLevels, setStockLevels] = useState<any[]>([]);
    
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [categoryFilter, setCategoryFilter] = useState('');
    const [isEditMode, setIsEditMode] = useState(false);
    const [editingRecipeId, setEditingRecipeId] = useState('');
    
    // Form state
    const [selectedProduct, setSelectedProduct] = useState('');
    const [outputType, setOutputType] = useState<'SemiFinished' | 'FinishedGood'>('FinishedGood');
    const [productionCategory, setProductionCategory] = useState('Masas');
    const [yieldQuantity, setYieldQuantity] = useState(1);
    const [imageUrl, setImageUrl] = useState('');
    const [ingredients, setIngredients] = useState<Array<{ingredient_product_id: string, quantity: number, unit_cost: number, usage: string}>>([]);

    useEffect(() => {
        fetchRecipes();
        fetchDependencies();
    }, []);

    const fetchRecipes = async () => {
        try {
            const response = await axios.get('/api/v1/production/boms', { params: { per_page: 100 } });
            // Extract the paginated data
            setRecipes(response.data.data || []);
        } catch (error) {
            console.error('Error fetching recipes:', error);
        }
    };

    const fetchDependencies = async () => {
        try {
            const [prodRes, rawRes, stockRes] = await Promise.all([
                axios.get('/api/v1/products'),
                axios.get('/api/v1/production/raw-materials'),
                axios.get('/api/v1/inventory/levels'),
            ]);
            setProducts(prodRes.data.data || prodRes.data || []);
            setRawMaterials(rawRes.data.data || rawRes.data || []);
            setStockLevels(stockRes.data.data || []);
        } catch (error) {
            console.error('Error fetching dependencies:', error);
        }
    };

    const addIngredientRow = () => {
        setIngredients([...ingredients, { ingredient_product_id: '', quantity: 1, unit_cost: 0, usage: '' }]);
    };

    const removeIngredientRow = (index: number) => {
        setIngredients(ingredients.filter((_, i) => i !== index));
    };

    const updateIngredient = (index: number, field: string, value: any) => {
        const newIngredients = [...ingredients];
        newIngredients[index] = { ...newIngredients[index], [field]: value };
        setIngredients(newIngredients);
    };

    const handleIngredientChange = (index: number, materialId: string) => {
        const material = products.find(rm => rm.id === materialId);
        const stock = stockLevels.find(level => level.variant?.product_id === materialId);
        updateIngredient(index, 'ingredient_product_id', materialId);
        updateIngredient(index, 'unit_cost', stock ? (Number(stock.average_unit_cost) || 0) : (Number(material?.base_price) || 0));
    };

    const totalCost = useMemo(() => {
        return ingredients.reduce((sum, item) => sum + ((Number(item.quantity) || 0) * (Number(item.unit_cost) || 0)), 0);
    }, [ingredients]);

    const unitCost = useMemo(() => {
        if (yieldQuantity > 0) {
            return totalCost / yieldQuantity;
        }
        return 0;
    }, [totalCost, yieldQuantity]);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            const selectedProdName = products.find((p: any) => p.id === selectedProduct)?.name || 'Receta';
            
            const payload = {
                product_id: selectedProduct,
                reference: `REC-${selectedProdName.substring(0, 5).toUpperCase()}-${Math.floor(Math.random() * 1000)}`,
                base_quantity: yieldQuantity,
                output_type: outputType,
                production_category: productionCategory,
                image_url: imageUrl,
                components: ingredients.map(ing => ({
                    product_id: ing.ingredient_product_id,
                    quantity: ing.quantity,
                    usage: ing.usage || null,
                }))
            };

            if (isEditMode) {
                // Remove reference/version for update as they might be handled differently, 
                // but let's just send what updateBom expects.
                await axios.put(`/api/v1/production/boms/${editingRecipeId}`, payload);
            } else {
                await axios.post('/api/v1/production/boms', payload);
            }

            setIsModalOpen(false);
            resetForm();
            fetchRecipes();
        } catch (error) {
            console.error('Error saving recipe:', error);
        }
    };

    const handleEdit = (recipe: any) => {
        try {
            setIsEditMode(true);
            setEditingRecipeId(recipe?.id || '');
            setSelectedProduct(recipe?.product_id || '');
            setOutputType(recipe?.product?.product_type === 'SemiFinished' ? 'SemiFinished' : 'FinishedGood');
            setProductionCategory(recipe?.product?.production_category || 'Otros');
            setYieldQuantity(Number(recipe?.base_quantity) || 1);
            setImageUrl(recipe?.product?.image_url || '');
            
            const comps = Array.isArray(recipe?.components) ? recipe.components : [];
            setIngredients(comps.map((c: any) => {
                const matId = c?.product_id || c?.product?.id || '';
                const material = products.find(rm => rm.id === matId);
                const stock = stockLevels.find(level => level.variant?.product_id === matId);
                return {
                    ingredient_product_id: matId,
                    quantity: Number(c?.quantity) || 1,
                    unit_cost: stock ? (Number(stock.average_unit_cost) || 0) : (Number(material?.base_price) || 0),
                    usage: c?.usage || '',
                };
            }));
            setIsModalOpen(true);
        } catch (error) {
            console.error("Error setting edit mode:", error);
            alert("Hubo un error al intentar editar la receta.");
        }
    };

    const handleDelete = async (id: string) => {
        if (confirm('¿Estás seguro de eliminar esta receta?')) {
            try {
                await axios.delete(`/api/v1/production/boms/${id}`);
                fetchRecipes();
            } catch (error) {
                console.error('Error deleting recipe:', error);
            }
        }
    };

    const handlePrint = (recipe: any) => {
        const printWindow = window.open('', '_blank');
        if (!printWindow) return;
        
        const html = `
            <html>
                <head>
                    <title>Receta: ${recipe.product?.name || recipe.reference}</title>
                    <style>
                        body { font-family: system-ui, sans-serif; padding: 2rem; color: #1a1a1a; }
                        h1 { border-bottom: 2px solid #eee; padding-bottom: 0.5rem; margin-bottom: 0.5rem; }
                        .meta { color: #666; margin-bottom: 2rem; }
                        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
                        th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
                        th { font-weight: 600; color: #666; background: #f9fafb; }
                    </style>
                </head>
                <body>
                    <h1>${recipe.product?.name || recipe.reference}</h1>
                    <div class="meta">
                        <p><strong>Rendimiento:</strong> ${recipe.base_quantity} ${recipe.product?.base_unit?.abbreviation || 'unidades'}</p>
                        <p><strong>Versión:</strong> ${recipe.version}</p>
                        <p><strong>Referencia:</strong> ${recipe.reference}</p>
                    </div>
                    
                    <h2>Ingredientes</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Insumo</th>
                                <th>Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${recipe.components?.map((ing: any) => `
                                <tr>
                                    <td>${ing.product?.name || 'Insumo'}</td>
                                    <td>${ing.quantity} ${ing.product?.base_unit?.abbreviation || ''}</td>
                                </tr>
                            `).join('') || ''}
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 3rem; text-align: center; color: #999; font-size: 0.875rem;">
                        Impreso desde Kamelie ERP
                    </div>
                </body>
            </html>
        `;
        
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 250);
    };

    const resetForm = () => {
        setIsEditMode(false);
        setEditingRecipeId('');
        setSelectedProduct('');
        setOutputType('FinishedGood');
        setProductionCategory('Masas');
        setYieldQuantity(1);
        setImageUrl('');
        setIngredients([{ ingredient_product_id: '', quantity: 1, unit_cost: 0, usage: '' }]);
    };

    const filteredRecipes = recipes.filter((recipe: any) =>
        recipe.product?.name.toLowerCase().includes(searchQuery.toLowerCase()) &&
        (!categoryFilter || (recipe.product?.production_category || 'Otros') === categoryFilter)
    );

    const breadcrumbs = [
        { label: 'Cocina & Producción', url: '/produccion' },
        { label: 'Libro de Recetas (BoM)' }
    ];

    return (
        <Layout breadcrumbs={breadcrumbs}>
            <Head title="Recetas" />
            
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-1 overflow-auto">
                {/* Header */}
                <div className="flex justify-between items-center mb-8">
                    <div className="flex items-center gap-4">
                        <Link href="/catalog" className="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                            <ArrowLeft className="w-6 h-6 text-gray-600" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                                <ChefHat className="w-6 h-6 text-[#1A1A1A]" />
                                Recetas y Fórmulas
                            </h1>
                            <p className="text-gray-500 mt-1">
                                Crea recetas para fabricar tus productos y calcula sus costos
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={() => {
                            resetForm();
                            setIsModalOpen(true);
                        }}
                        className="bg-[#1A1A1A] text-white px-4 py-2.5 rounded-lg flex items-center gap-2 hover:bg-black transition-colors shadow-sm"
                    >
                        <Plus className="w-5 h-5" />
                        <span>Nueva Receta</span>
                    </button>
                </div>

                {/* Filters */}
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col sm:flex-row gap-3">
                    <div className="flex-1 relative">
                        <Search className="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            type="text"
                            placeholder="Buscar receta..."
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                        />
                    </div>
                    <select
                        value={categoryFilter}
                        onChange={(e) => setCategoryFilter(e.target.value)}
                        className="bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-black/5 sm:w-60"
                    >
                        <option value="">Todas las categorías</option>
                        {PRODUCTION_CATEGORIES.map(category => <option key={category} value={category}>{category}</option>)}
                    </select>
                </div>

                {/* Table */}
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    {filteredRecipes.map((recipe: any) => (
                        <div key={recipe.id} className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                            {recipe.product?.image_url && (
                                <div className="h-48 w-full overflow-hidden bg-gray-100">
                                    <img src={recipe.product.image_url} alt={recipe.product.name} className="w-full h-full object-cover" />
                                </div>
                            )}
                            <div className="p-6">
                                <span className="inline-flex rounded-full bg-orange-50 px-2.5 py-1 text-xs font-semibold text-orange-700 mb-3">
                                    {recipe.product?.production_category || 'Otros'}
                                </span>
                                <div className="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 className="font-bold text-lg text-gray-900">{recipe.product?.name || recipe.reference}</h3>
                                        <p className="text-sm text-gray-500">Rinde: {recipe.base_quantity} {recipe.product?.base_unit?.abbreviation || 'unidades'}</p>
                                        <p className="text-sm text-emerald-700 mt-1">Costo estimado por unidad: Bs. {Number(recipe.estimated_unit_cost || 0).toFixed(2)}</p>
                                    </div>
                                <div className="text-right">
                                    <div className="text-sm font-medium text-gray-700">Versión {recipe.version}</div>
                                    <div className="flex gap-3 justify-end mt-2 items-center">
                                        <button onClick={() => handlePrint(recipe)} className="text-gray-600 hover:text-gray-900 flex items-center gap-1 text-sm font-medium" title="Imprimir Receta">
                                            <Printer className="w-4 h-4" />
                                        </button>
                                        <button onClick={() => handleEdit(recipe)} className="text-blue-600 hover:text-blue-800 text-sm font-medium">Editar</button>
                                        <button onClick={() => handleDelete(recipe.id)} className="text-red-600 hover:text-red-800 text-sm font-medium">Eliminar</button>
                                    </div>
                                </div>
                            </div>
                            
                            <div className="mt-4 pt-4 border-t border-gray-100">
                                <h4 className="text-sm font-semibold text-gray-700 mb-2">Ingredientes ({recipe.components?.length || 0})</h4>
                                <ul className="space-y-2 text-sm text-gray-600">
                                    {recipe.components?.slice(0, 3).map((ing: any) => (
                                        <li key={ing.id} className="flex justify-between">
                                            <span>{ing.quantity} x {ing.product?.name || 'Insumo'}</span>
                                        </li>
                                    ))}
                                    {recipe.components?.length > 3 && (
                                        <li className="text-gray-400 italic">...y {recipe.components.length - 3} más</li>
                                    )}
                                </ul>
                            </div>
                            </div>
                        </div>
                    ))}
                </div>
            </div>

            {/* Modal */}
            {isModalOpen && (
                <div className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-2xl w-full max-w-3xl shadow-xl flex flex-col max-h-[90vh]">
                        <div className="flex items-center justify-between p-6 border-b border-gray-100">
                            <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                                <ChefHat className="w-5 h-5 text-gray-600" />
                                {isEditMode ? 'Editar Receta' : 'Diseñar Receta'}
                            </h2>
                            <button
                                onClick={() => setIsModalOpen(false)}
                                className="text-gray-400 hover:text-gray-600 transition-colors p-2 hover:bg-gray-100 rounded-full"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <div className="p-6 overflow-y-auto flex-1">
                            <form id="recipe-form" onSubmit={handleSubmit} className="space-y-6">
                                <div className="grid grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">
                                            Producto a Fabricar *
                                        </label>
                                        <select
                                            required
                                            value={selectedProduct}
                                            onChange={(e) => setSelectedProduct(e.target.value)}
                                            className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                                        >
                                            <option value="">Selecciona el resultado de la receta...</option>
                                            {products.filter((p: any) => p.product_type !== 'RawMaterial').map((p: any) => (
                                                <option key={p.id} value={p.id}>{p.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Resultado de producción</label>
                                        <select value={outputType} onChange={(e) => setOutputType(e.target.value as 'SemiFinished' | 'FinishedGood')} className="w-full px-4 py-2 border border-gray-200 rounded-lg">
                                            <option value="SemiFinished">Semielaborado / congelado (stock interno)</option>
                                            <option value="FinishedGood">Producto final listo para vender</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Categoría de producción</label>
                                        <select value={productionCategory} onChange={(e) => setProductionCategory(e.target.value)} className="w-full px-4 py-2 border border-gray-200 rounded-lg">
                                            {PRODUCTION_CATEGORIES.map(category => <option key={category} value={category}>{category}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">
                                            Cantidad que rinde (Yield) *
                                        </label>
                                        <div className="flex items-center gap-2">
                                            <input
                                                type="number"
                                                required
                                                min="0.01"
                                                step="0.01"
                                                value={yieldQuantity}
                                                onChange={(e) => setYieldQuantity(parseFloat(e.target.value) || 0)}
                                                className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                                            />
                                            <span className="text-sm text-gray-500">Unidades</span>
                                        </div>
                                    </div>
                                    <div className="col-span-2">
                                        <label className="block text-sm font-medium text-gray-700 mb-1">
                                            URL de la foto (opcional)
                                        </label>
                                        <input
                                            type="url"
                                            placeholder="https://ejemplo.com/foto.jpg"
                                            value={imageUrl}
                                            onChange={(e) => setImageUrl(e.target.value)}
                                            className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <div className="flex justify-between items-center mb-4">
                                        <h3 className="text-lg font-semibold text-gray-900">Ingredientes y semielaborados</h3>
                                        <button
                                            type="button"
                                            onClick={addIngredientRow}
                                            className="text-sm text-[#1A1A1A] font-medium hover:underline flex items-center gap-1"
                                        >
                                            <Plus className="w-4 h-4" /> Agregar componente
                                        </button>
                                    </div>

                                    <div className="space-y-3">
                                        {ingredients.map((ing, idx) => (
                                            <div key={idx} className="flex gap-3 items-end bg-white p-3 border border-gray-200 rounded-lg shadow-sm">
                                                <div className="flex-1">
                                                    <label className="block text-xs font-medium text-gray-500 mb-1">Insumo / stock interno</label>
                                                    <select
                                                        required
                                                        value={ing.ingredient_product_id}
                                                        onChange={(e) => handleIngredientChange(idx, e.target.value)}
                                                        className="w-full px-3 py-1.5 border border-gray-200 rounded text-sm"
                                                    >
                                                        <option value="">Seleccionar...</option>
                                                        {products.filter((p: any) => p.id !== selectedProduct && p.product_type !== 'FinishedGood').map((rm: any) => (
                                                            <option key={rm.id} value={rm.id}>{rm.name} ({rm.base_unit?.abbreviation})</option>
                                                        ))}
                                                    </select>
                                                </div>
                                                <div className="w-24">
                                                    <label className="block text-xs font-medium text-gray-500 mb-1">Cantidad</label>
                                                    <input
                                                        type="number"
                                                        required
                                                        min="0.01"
                                                        step="0.01"
                                                        value={ing.quantity}
                                                        onChange={(e) => updateIngredient(idx, 'quantity', parseFloat(e.target.value) || 0)}
                                                        className="w-full px-3 py-1.5 border border-gray-200 rounded text-sm"
                                                    />
                                                </div>
                                                <div className="w-32">
                                                    <label className="block text-xs font-medium text-gray-500 mb-1">Uso (opcional)</label>
                                                    <input
                                                        type="text"
                                                        value={ing.usage}
                                                        onChange={(e) => updateIngredient(idx, 'usage', e.target.value)}
                                                        placeholder="Relleno"
                                                        className="w-full px-3 py-1.5 border border-gray-200 rounded text-sm"
                                                    />
                                                </div>
                                                <div className="w-32">
                                                    <label className="block text-xs font-medium text-gray-500 mb-1">Costo Unitario (Bs)</label>
                                                    <input
                                                        type="number"
                                                        required
                                                        min="0"
                                                        step="0.01"
                                                        value={ing.unit_cost}
                                                        onChange={(e) => updateIngredient(idx, 'unit_cost', parseFloat(e.target.value) || 0)}
                                                        className="w-full px-3 py-1.5 border border-gray-200 rounded text-sm"
                                                    />
                                                </div>
                                                <div className="w-24 pb-1.5 text-right font-medium text-gray-900">
                                                    Bs. {((Number(ing.quantity) || 0) * (Number(ing.unit_cost) || 0)).toFixed(2)}
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => removeIngredientRow(idx)}
                                                    className="p-1.5 text-red-400 hover:text-red-600 hover:bg-red-50 rounded"
                                                    disabled={ingredients.length === 1}
                                                >
                                                    <Trash2 className="w-4 h-4" />
                                                </button>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            </form>
                        </div>
                        
                        {/* Footer Totals */}
                        <div className="border-t border-gray-200 p-6 bg-gray-50 flex justify-between items-center rounded-b-2xl">
                            <div className="flex gap-8">
                                <div>
                                    <p className="text-sm text-gray-500">Costo Total de Receta</p>
                                    <p className="text-xl font-bold text-gray-900">Bs. {totalCost.toFixed(2)}</p>
                                </div>
                                <div>
                                    <p className="text-sm text-gray-500">Costo Unitario (por masa/unidad)</p>
                                    <p className="text-xl font-bold text-[#1A1A1A]">Bs. {unitCost.toFixed(2)}</p>
                                </div>
                            </div>
                            <div className="flex gap-3">
                                <button
                                    type="button"
                                    onClick={() => setIsModalOpen(false)}
                                    className="px-4 py-2 text-gray-600 hover:text-gray-900 font-medium transition-colors"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    form="recipe-form"
                                    className="bg-[#1A1A1A] text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors shadow-sm"
                                >
                                    Guardar Receta
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </Layout>
    );
}
