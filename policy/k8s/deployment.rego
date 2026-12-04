package main
import rego.v1
containers contains c if {
    input.kind == "Deployment"
    some c in input.spec.template.spec.containers
}
deny contains "Faltan limits" if { some c in containers; not c.resources.limits }
deny contains "Falta readinessProbe" if { some c in containers; not c.readinessProbe }
deny contains "Se requiere runAsNonRoot" if { some c in containers; not c.securityContext.runAsNonRoot }
deny contains "Se requieren dos replicas" if { input.kind == "Deployment"; object.get(input.spec,"replicas",1) < 2 }
# Regla propia: no montar credenciales del ServiceAccount si no se usa la API del clúster.
deny contains "automountServiceAccountToken debe ser false" if {
    input.kind == "Deployment"
    object.get(input.spec.template.spec,"automountServiceAccountToken",true) != false
}
