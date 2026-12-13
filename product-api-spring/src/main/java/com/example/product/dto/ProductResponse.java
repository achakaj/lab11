package com.example.product.dto;

import com.example.product.model.Product;
import io.swagger.v3.oas.annotations.media.Schema;

import java.math.BigDecimal;

// Representation renvoyee au client
@Schema(name = "Product", description = "Produit")
public record ProductResponse(
        @Schema(description = "Identifiant", example = "1") Long id,
        @Schema(description = "Nom du produit", example = "Clavier mécanique") String name,
        @Schema(description = "Prix", example = "79.99") BigDecimal price
) {
    public static ProductResponse from(Product p) {
        return new ProductResponse(p.getId(), p.getName(), p.getPrice());
    }
}
