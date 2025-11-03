function reverseString(str) {
    return str.split('').reverse().join('');
}

// Example usage:
let text = "hello moto";
let reversed = reverseString(text);

console.log("Reversed string: " + reversed);
