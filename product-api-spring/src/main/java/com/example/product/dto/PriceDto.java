package com.example.product.dto;

import io.swagger.v3.oas.annotations.media.Schema;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.PositiveOrZero;

import java.math.BigDecimal;

// Corps du PATCH /api/products/{id}/price (exercice 1)
@Schema(name = "PriceInput", description = "Nouveau prix d'un produit")
public record PriceDto(
        @Schema(description = "Nouveau prix (>= 0)", example = "69.90", requiredMode = Schema.RequiredMode.REQUIRED)
        @NotNull(message = "price is required")
        @PositiveOrZero(message = "price must be >= 0")
        BigDecimal price
) {
}
