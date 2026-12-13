package com.example.product.dto;

import io.swagger.v3.oas.annotations.media.Schema;
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.PositiveOrZero;

import java.math.BigDecimal;

// Corps attendu pour POST et PUT
@Schema(name = "ProductInput", description = "Donnees envoyees pour creer ou modifier un produit")
public record ProductDto(
        @Schema(description = "Nom du produit", example = "Clavier mécanique", requiredMode = Schema.RequiredMode.REQUIRED)
        @NotBlank(message = "name is required")
        String name,

        @Schema(description = "Prix (2 decimales, >= 0)", example = "79.99", requiredMode = Schema.RequiredMode.REQUIRED)
        @NotNull(message = "price is required")
        @PositiveOrZero(message = "price must be >= 0")
        BigDecimal price
) {
}
