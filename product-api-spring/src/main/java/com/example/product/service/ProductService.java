package com.example.product.service;

import com.example.product.dto.ProductDto;
import com.example.product.dto.ProductResponse;
import com.example.product.model.Product;
import com.example.product.repository.ProductRepository;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.math.BigDecimal;
import java.math.RoundingMode;
import java.util.List;

@Service
public class ProductService {

    private final ProductRepository repository;

    // injection par constructeur (pas de @Autowired sur le champ)
    public ProductService(ProductRepository repository) {
        this.repository = repository;
    }

    public List<ProductResponse> findAll() {
        return repository.findAll().stream().map(ProductResponse::from).toList();
    }

    public ProductResponse findById(Long id) {
        return ProductResponse.from(get(id));
    }

    @Transactional
    public ProductResponse create(ProductDto dto) {
        Product p = new Product(dto.name().trim(), scale(dto.price()));
        return ProductResponse.from(repository.save(p));
    }

    @Transactional
    public ProductResponse update(Long id, ProductDto dto) {
        Product p = get(id);
        p.setName(dto.name().trim());
        p.setPrice(scale(dto.price()));
        return ProductResponse.from(repository.save(p));
    }

    @Transactional
    public ProductResponse updatePrice(Long id, BigDecimal price) {
        Product p = get(id);
        p.setPrice(scale(price));
        return ProductResponse.from(repository.save(p));
    }

    @Transactional
    public void delete(Long id) {
        repository.delete(get(id));
    }

    private Product get(Long id) {
        return repository.findById(id).orElseThrow(() -> new ProductNotFoundException(id));
    }

    // prix toujours a 2 decimales
    private BigDecimal scale(BigDecimal price) {
        return price.setScale(2, RoundingMode.HALF_UP);
    }
}
