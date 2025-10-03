<?php
/**
 * Sistema de Paginación
 * Cumple con ISO/IEC 25010 - Rendimiento y Usabilidad
 */
class Paginator {
    private $totalItems;
    private $itemsPerPage;
    private $currentPage;
    private $totalPages;
    private $baseUrl;
    private $queryParams;
    
    public function __construct($totalItems, $itemsPerPage = 10, $currentPage = 1, $baseUrl = '', $queryParams = []) {
        $this->totalItems = (int)$totalItems;
        $this->itemsPerPage = (int)$itemsPerPage;
        $this->currentPage = max(1, (int)$currentPage);
        $this->baseUrl = $baseUrl;
        $this->queryParams = $queryParams;
        
        $this->totalPages = ceil($this->totalItems / $this->itemsPerPage);
        $this->currentPage = min($this->currentPage, $this->totalPages);
    }
    
    /**
     * Obtener offset para consultas SQL
     */
    public function getOffset() {
        return ($this->currentPage - 1) * $this->itemsPerPage;
    }
    
    /**
     * Obtener límite para consultas SQL
     */
    public function getLimit() {
        return $this->itemsPerPage;
    }
    
    /**
     * Obtener información de paginación
     */
    public function getPaginationInfo() {
        return [
            'current_page' => $this->currentPage,
            'total_pages' => $this->totalPages,
            'total_items' => $this->totalItems,
            'items_per_page' => $this->itemsPerPage,
            'offset' => $this->getOffset(),
            'limit' => $this->getLimit(),
            'has_previous' => $this->currentPage > 1,
            'has_next' => $this->currentPage < $this->totalPages,
            'previous_page' => $this->currentPage > 1 ? $this->currentPage - 1 : null,
            'next_page' => $this->currentPage < $this->totalPages ? $this->currentPage + 1 : null
        ];
    }
    
    /**
     * Generar HTML de paginación
     */
    public function render($showInfo = true, $showFirstLast = true, $maxVisiblePages = 5) {
        if ($this->totalPages <= 1) {
            return '';
        }
        
        $html = '<div class="pagination-wrapper">';
        
        if ($showInfo) {
            $html .= '<div class="pagination-info">';
            $startItem = $this->getOffset() + 1;
            $endItem = min($this->getOffset() + $this->itemsPerPage, $this->totalItems);
            $html .= "Mostrando {$startItem}-{$endItem} de {$this->totalItems} elementos";
            $html .= '</div>';
        }
        
        $html .= '<nav class="pagination-nav" aria-label="Paginación">';
        $html .= '<ul class="pagination">';
        
        // Botón "Primera página"
        if ($showFirstLast && $this->currentPage > 1) {
            $html .= '<li class="page-item">';
            $html .= '<a class="page-link" href="' . $this->buildUrl(1) . '" title="Primera página">';
            $html .= '<i class="fas fa-angle-double-left"></i>';
            $html .= '</a></li>';
        }
        
        // Botón "Página anterior"
        if ($this->currentPage > 1) {
            $html .= '<li class="page-item">';
            $html .= '<a class="page-link" href="' . $this->buildUrl($this->currentPage - 1) . '" title="Página anterior">';
            $html .= '<i class="fas fa-angle-left"></i>';
            $html .= '</a></li>';
        }
        
        // Páginas numeradas
        $startPage = max(1, $this->currentPage - floor($maxVisiblePages / 2));
        $endPage = min($this->totalPages, $startPage + $maxVisiblePages - 1);
        
        if ($endPage - $startPage + 1 < $maxVisiblePages) {
            $startPage = max(1, $endPage - $maxVisiblePages + 1);
        }
        
        // Puntos suspensivos al inicio
        if ($startPage > 1) {
            $html .= '<li class="page-item disabled">';
            $html .= '<span class="page-link">...</span>';
            $html .= '</li>';
        }
        
        // Páginas
        for ($i = $startPage; $i <= $endPage; $i++) {
            $html .= '<li class="page-item' . ($i == $this->currentPage ? ' active' : '') . '">';
            
            if ($i == $this->currentPage) {
                $html .= '<span class="page-link">' . $i . '</span>';
            } else {
                $html .= '<a class="page-link" href="' . $this->buildUrl($i) . '">' . $i . '</a>';
            }
            
            $html .= '</li>';
        }
        
        // Puntos suspensivos al final
        if ($endPage < $this->totalPages) {
            $html .= '<li class="page-item disabled">';
            $html .= '<span class="page-link">...</span>';
            $html .= '</li>';
        }
        
        // Botón "Página siguiente"
        if ($this->currentPage < $this->totalPages) {
            $html .= '<li class="page-item">';
            $html .= '<a class="page-link" href="' . $this->buildUrl($this->currentPage + 1) . '" title="Página siguiente">';
            $html .= '<i class="fas fa-angle-right"></i>';
            $html .= '</a></li>';
        }
        
        // Botón "Última página"
        if ($showFirstLast && $this->currentPage < $this->totalPages) {
            $html .= '<li class="page-item">';
            $html .= '<a class="page-link" href="' . $this->buildUrl($this->totalPages) . '" title="Última página">';
            $html .= '<i class="fas fa-angle-double-right"></i>';
            $html .= '</a></li>';
        }
        
        $html .= '</ul>';
        $html .= '</nav>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Construir URL para una página específica
     */
    private function buildUrl($page) {
        $params = array_merge($this->queryParams, ['page' => $page]);
        $queryString = http_build_query($params);
        
        if ($this->baseUrl) {
            $separator = strpos($this->baseUrl, '?') !== false ? '&' : '?';
            return $this->baseUrl . $separator . $queryString;
        }
        
        return '?' . $queryString;
    }
    
    /**
     * Generar selector de elementos por página
     */
    public function renderItemsPerPageSelector($options = [10, 25, 50, 100]) {
        $html = '<div class="items-per-page-selector">';
        $html .= '<label for="items-per-page">Elementos por página:</label>';
        $html .= '<select id="items-per-page" onchange="changeItemsPerPage(this.value)">';
        
        foreach ($options as $option) {
            $selected = $this->itemsPerPage == $option ? ' selected' : '';
            $html .= "<option value=\"{$option}\"{$selected}>{$option}</option>";
        }
        
        $html .= '</select>';
        $html .= '</div>';
        
        // JavaScript para cambiar elementos por página
        $html .= '<script>';
        $html .= 'function changeItemsPerPage(itemsPerPage) {';
        $html .= '    var url = new URL(window.location);';
        $html .= '    url.searchParams.set("items_per_page", itemsPerPage);';
        $html .= '    url.searchParams.delete("page");'; // Reset a página 1
        $html .= '    window.location.href = url.toString();';
        $html .= '}';
        $html .= '</script>';
        
        return $html;
    }
    
    /**
     * Obtener datos paginados desde base de datos
     */
    public static function paginateQuery($query, $countQuery, $params = [], $page = 1, $itemsPerPage = 10) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Obtener total de elementos
            $stmt = $db->prepare($countQuery);
            $stmt->execute($params);
            $totalItems = $stmt->fetchColumn();
            
            // Crear paginador
            $paginator = new self($totalItems, $itemsPerPage, $page);
            
            // Obtener datos paginados
            $paginatedQuery = $query . ' LIMIT ' . $paginator->getLimit() . ' OFFSET ' . $paginator->getOffset();
            $stmt = $db->prepare($paginatedQuery);
            $stmt->execute($params);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'data' => $data,
                'paginator' => $paginator,
                'pagination_info' => $paginator->getPaginationInfo()
            ];
            
        } catch (Exception $e) {
            Logger::error("Pagination query failed", [
                'query' => $query,
                'error' => $e->getMessage()
            ]);
            
            return [
                'data' => [],
                'paginator' => new self(0, $itemsPerPage, $page),
                'pagination_info' => []
            ];
        }
    }
    
    /**
     * Obtener página actual desde parámetros GET
     */
    public static function getCurrentPage() {
        return max(1, (int)($_GET['page'] ?? 1));
    }
    
    /**
     * Obtener elementos por página desde parámetros GET
     */
    public static function getItemsPerPage($default = 10) {
        $itemsPerPage = (int)($_GET['items_per_page'] ?? $default);
        $allowedValues = [10, 25, 50, 100];
        
        return in_array($itemsPerPage, $allowedValues) ? $itemsPerPage : $default;
    }
}
