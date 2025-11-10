<?php
namespace Core;

class FormHelper {
    public function input($name, $value = '', $attributes = []) {
        $attrs = $this->buildAttributes($attributes);
        return "<input type=\"text\" name=\"{$name}\" value=\"{$value}\" {$attrs}>";
    }
    
    public function select($name, $options, $selected = null, $attributes = []) {
        $attrs = $this->buildAttributes($attributes);
        $html = "<select name=\"{$name}\" {$attrs}>";
        
        foreach ($options as $value => $label) {
            $isSelected = $value == $selected ? ' selected' : '';
            $html .= "<option value=\"{$value}\"{$isSelected}>{$label}</option>";
        }
        
        $html .= "</select>";
        return $html;
    }
    
    public function csrf() {
        $token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
    }
    
    private function buildAttributes($attributes) {
        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= " {$key}=\"{$value}\"";
        }
        return $attrs;
    }
}