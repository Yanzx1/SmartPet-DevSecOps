package main
import rego.v1

deny contains "La imagen base requiere una versión, no latest" if {
    some i in input
    lower(i.Cmd) == "from"
    image := i.Value[0]
    not contains(image, ":")
}
deny contains "No se permite latest" if {
    some i in input
    lower(i.Cmd) == "from"
    endswith(i.Value[0], ":latest")
}
users := [i.Value[0] | some i in input; lower(i.Cmd) == "user"]
deny contains "USER debe ser numérico y distinto de root" if {
    count(users) == 0
}
deny contains "USER debe ser numérico y distinto de root" if {
    count(users) > 0
    not regex.match("^[1-9][0-9]*(:[1-9][0-9]*)?$", users[count(users)-1])
}
