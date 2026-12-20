package com.umar.warunggo.ui.product

import com.umar.warunggo.data.model.ProductCategory
import com.umar.warunggo.data.model.UnitDto

/**
 * Form state for Add/Edit Product screen
 */
data class ProductFormState(
    val id: String? = null,
    val name: String = "",
    val price: String = "",
    val stock: String = "",
    val category: ProductCategory = ProductCategory.LAINNYA,
    val selectedUnit: UnitDto? = null,
    val availableUnits: List<UnitDto> = emptyList(),
    val showUnitDropdown: Boolean = false,
    val description: String = "",
    val imageUri: String? = null,
    val sku: String = "",
    
    // Validation errors
    val nameError: String? = null,
    val priceError: String? = null,
    val stockError: String? = null,
    
    // UI state
    val isLoading: Boolean = false,
    val isSaving: Boolean = false,
    val showImagePicker: Boolean = false,
    val showCategoryDropdown: Boolean = false,

    /** Pesan kegagalan simpan/update yang ditampilkan ke user. */
    val errorMessage: String? = null
) {
    /**
     * Check if form is valid for submission
     */
    val isValid: Boolean
        get() = name.trim().length >= 3 &&
                (numericPrice ?: 0.0) > 0.0 &&
                (numericStock ?: -1.0) >= 0.0 &&
                nameError == null &&
                priceError == null &&
                stockError == null
    
    /**
     * Get numeric price value
     */
    val numericPrice: Double?
        get() = price.replace("[^0-9]".toRegex(), "").toDoubleOrNull()
    
    /**
     * Get numeric stock value
     */
    val numericStock: Double?
        get() = stock.trim().replace(',', '.').toDoubleOrNull()
}
