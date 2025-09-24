import { Address } from "./AddressInterface";

export interface User {
    id: number;
    username: string;
    role: string;
    addresses: Address[];
}