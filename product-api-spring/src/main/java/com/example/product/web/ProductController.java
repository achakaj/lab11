package com.example.product.web;

import com.example.product.dto.ErrorResponse;
import com.example.product.dto.PriceDto;
import com.example.product.dto.ProductDto;
import com.example.product.dto.ProductResponse;
import com.example.product.service.ProductService;
import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.Parameter;
import io.swagger.v3.oas.annotations.media.ArraySchema;
import io.swagger.v3.oas.annotations.media.Content;
import io.swagger.v3.oas.annotations.media.Schema;
import io.swagger.v3.oas.annotations.responses.ApiResponse;
import io.swagger.v3.oas.annotations.responses.ApiResponses;
import io.swagger.v3.oas.annotations.security.SecurityRequirement;
import io.swagger.v3.oas.annotations.tags.Tag;
import jakarta.validation.Valid;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.DeleteMapping;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PatchMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.PutMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

import java.util.List;

@RestController
@RequestMapping("/api/products")
@Tag(name = "Products", description = "Gestion des produits")
@SecurityRequirement(name = "bearerAuth")
@ApiResponse(responseCode = "401", description = "Cle API absente ou invalide",
        content = @Content(schema = @Schema(implementation = ErrorResponse.class)))
public class ProductController {

    private final ProductService service;

    public ProductController(ProductService service) {
        this.service = service;
    }

    @GetMapping
    @Operation(summary = "Lister les produits", description = "Renvoie un tableau JSON simple (pas de pagination)")
    @ApiResponses({
            @ApiResponse(responseCode = "200", description = "Liste des produits",
                    content = @Content(array = @ArraySchema(schema = @Schema(implementation = ProductResponse.class))))
    })
    public List<ProductResponse> findAll() {
        return service.findAll();
    }

    @GetMapping("/{id}")
    @Operation(summary = "Recuperer un produit par son id")
    @ApiResponses({
            @ApiResponse(responseCode = "200", description = "Produit trouve",
                    content = @Content(schema = @Schema(implementation = ProductResponse.class))),
            @ApiResponse(responseCode = "404", description = "Produit inconnu",
                    content = @Content(schema = @Schema(implementation = ErrorResponse.class)))
    })
    public ProductResponse findById(@Parameter(description = "Id du produit", example = "1") @PathVariable Long id) {
        return service.findById(id);
    }

    @PostMapping
    @Operation(summary = "Creer un produit")
    @ApiResponses({
            @ApiResponse(responseCode = "201", description = "Produit cree",
                    content = @Content(schema = @Schema(implementation = ProductResponse.class))),
            @ApiResponse(responseCode = "400", description = "Donnees invalides",
                    content = @Content(schema = @Schema(implementation = ErrorResponse.class)))
    })
    public ResponseEntity<ProductResponse> create(@Valid @RequestBody ProductDto dto) {
        return ResponseEntity.status(HttpStatus.CREATED).body(service.create(dto));
    }

    @PutMapping("/{id}")
    @Operation(summary = "Modifier un produit")
    @ApiResponses({
            @ApiResponse(responseCode = "200", description = "Produit modifie",
                    content = @Content(schema = @Schema(implementation = ProductResponse.class))),
            @ApiResponse(responseCode = "400", description = "Donnees invalides",
                    content = @Content(schema = @Schema(implementation = ErrorResponse.class))),
            @ApiResponse(responseCode = "404", description = "Produit inconnu",
                    content = @Content(schema = @Schema(implementation = ErrorResponse.class)))
    })
    public ProductResponse update(@Parameter(description = "Id du produit", example = "1") @PathVariable Long id,
                                  @Valid @RequestBody ProductDto dto) {
        return service.update(id, dto);
    }

    @PatchMapping("/{id}/price")
    @Operation(summary = "Modifier uniquement le prix (exercice 1)")
    @ApiResponses({
            @ApiResponse(responseCode = "200", description = "Prix modifie",
                    content = @Content(schema = @Schema(implementation = ProductResponse.class))),
            @ApiResponse(responseCode = "400", description = "Prix invalide",
                    content = @Content(schema = @Schema(implementation = ErrorResponse.class))),
            @ApiResponse(responseCode = "404", description = "Produit inconnu",
                    content = @Content(schema = @Schema(implementation = ErrorResponse.class)))
    })
    public ProductResponse updatePrice(@Parameter(description = "Id du produit", example = "1") @PathVariable Long id,
                                       @Valid @RequestBody PriceDto dto) {
        return service.updatePrice(id, dto.price());
    }

    @DeleteMapping("/{id}")
    @Operation(summary = "Supprimer un produit")
    @ApiResponses({
            @ApiResponse(responseCode = "204", description = "Produit supprime", content = @Content),
            @ApiResponse(responseCode = "404", description = "Produit inconnu",
                    content = @Content(schema = @Schema(implementation = ErrorResponse.class)))
    })
    public ResponseEntity<Void> delete(@Parameter(description = "Id du produit", example = "1") @PathVariable Long id) {
        service.delete(id);
        return ResponseEntity.noContent().build();
    }
}
