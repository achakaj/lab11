package com.example.product.dto;

import com.fasterxml.jackson.annotation.JsonInclude;
import io.swagger.v3.oas.annotations.media.Schema;

import java.util.Map;

// Format d'erreur commun aux trois API
@Schema(name = "Error", description = "Erreur renvoyee par l'API")
@JsonInclude(JsonInclude.Include.NON_NULL)
public record ErrorResponse(
        @Schema(example = "400") int status,
        @Schema(example = "Validation failed") String message,
        @Schema(description = "Erreurs par champ", example = "{\"name\": \"name is required\"}") Map<String, String> errors
) {
    public static ErrorResponse of(int status, String message) {
        return new ErrorResponse(status, message, null);
    }
}
